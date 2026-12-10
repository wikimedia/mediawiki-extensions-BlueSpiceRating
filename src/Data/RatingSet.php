<?php

namespace BlueSpice\Rating\Data;

use MediaWiki\User\User;
use MWStake\MediaWiki\Component\DataStore\ResultSet;

class RatingSet extends ResultSet {
	/**
	 * @param Records[] $records
	 * @param int $total
	 */
	public function __construct( $records, $total = false ) {
		if ( !$total ) {
			$total = count( $records );
		}
		parent::__construct( $records, $total );
	}

	/**
	 * @param Records[] $ratings
	 * @param array $rules
	 * @return Records[]
	 */
	public function retrench( $ratings = false, $rules = [] ) {
		if ( !$ratings ) {
			$ratings = $this->getRecords();
		}
		if ( empty( $rules ) ) {
			return $ratings;
		}
		return array_filter( $ratings, static function ( Record $record ) use( $rules ) {
			foreach ( $rules as $fieldName => $value ) {
				if ( $record->get( $fieldName ) === null ) {
					return false;
				}
				if ( $record->get( $fieldName ) == $value ) {
					continue;
				}
				return false;
			}
			return true;
		} );
	}

	/**
	 * Make given ratings anon by removing userid and userip or request ratings
	 * with context and make the result anon.
	 * @param Record[] $ratings
	 * @param int $context
	 * @return Record[]
	 */
	public function getAnonRatings( $ratings = false, $context = 0 ) {
		if ( !$ratings ) {
			$ratings = $this->getRatings( $context );
		}
		$ratingsCopy = [];
		array_walk( $ratings, static function ( Record $record ) use ( &$ratingsCopy ) {
			$recordCopy = clone $record;
			$recordCopy->set( Record::USERID, 0 );
			$recordCopy->set( Record::ACTOR, 0 );
			$recordCopy->set( Record::USERIP, '' );
			$ratingsCopy[] = &$recordCopy;
		} );

		return $ratingsCopy;
	}

	/**
	 * Returns an array containing all ratings row arrays filtered by context.
	 * @param int $context
	 * @return array
	 */
	public function getRatings( $context = 0 ) {
		$rules = [];
		if ( !empty( $context ) ) {
			$rules[ Record::CONTEXT ] = $context;
		}
		return $this->retrench( $rules );
	}

	/**
	 * Total number of votes
	 * @param Records[] $ratings
	 * @param int $context
	 * @return int
	 */
	public function getTotal( $ratings = false, $context = 0 ) {
		if ( !$ratings ) {
			return count( $this->getRatings( $context ) );
		}
		return count( $ratings );
	}

	/**
	 * Total sum of given or all ratings.
	 * Note that this only works for integers!
	 * @param Records[] $ratings
	 * @param int $context
	 * @return int
	 */
	public function getSum( $ratings = false, $context = 0 ) {
		if ( !$ratings ) {
			$ratings = $this->getRatings( $context );
		}
		$total = 0;
		if ( empty( $ratings ) ) {
			return $total;
		}
		foreach ( $ratings as $rating ) {
			$total += $rating->get( Record::VALUE );
		}
		return $total;
	}

	/**
	 * Average vote value. Note that this only works for integers!
	 * @param Records[] $ratings
	 * @param int $context
	 * @return float
	 */
	public function getAverage( $ratings = false, $context = 0 ) {
		if ( !$ratings ) {
			$ratings = $this->getRatings( $context );
		}
		$total = $this->getTotal( $ratings, $context );
		if ( $total === 0 ) {
			// Prevent division by zero
			return 0;
		}
		return $this->getSum( $ratings, $context ) / $total;
	}

	/**
	 * returns if the user has already rated
	 * @param User $user
	 * @param Records[] $ratings
	 * @param int $context
	 * @return bool
	 */
	public function hasUserRated( User $user, $ratings = false, $context = 0 ) {
		return $this->getTotal(
			$this->getUserRatings( $user, $ratings, $context )
		) > 0;
	}

	/**
	 * Returns the users ratings
	 * @param User $user
	 * @param Records[] $ratings
	 * @param int $context
	 * @return Records[]
	 */
	public function getUserRatings( User $user, $ratings = false, $context = 0 ) {
		if ( !$ratings ) {
			$ratings = $this->getRatings( $context );
		}
		$rules = [];
		if ( $user->isRegistered() ) {
			// Users without an actor cannot have ratings; -1 never matches
			$rules[Record::ACTOR] = $user->getActorId() ?: -1;
		} else {
			$rules[Record::USERIP] = $user->getName();
		}
		return $this->retrench( $ratings, $rules );
	}
}
