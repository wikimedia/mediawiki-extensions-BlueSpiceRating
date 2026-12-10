<?php

namespace BlueSpice\Rating\Data;

use MWStake\MediaWiki\Component\DataStore\Filter;
use MWStake\MediaWiki\Component\DataStore\FilterFinder;
use MWStake\MediaWiki\Component\DataStore\IPrimaryDataProvider;
use MWStake\MediaWiki\Component\DataStore\ReaderParams;
use MWStake\MediaWiki\Component\DataStore\Record as DataStoreRecord;

class PrimaryDataProvider implements IPrimaryDataProvider {

	/**
	 * @var DataStoreRecord[]
	 */
	protected $data = [];

	/**
	 * @var \Wikimedia\Rdbms\IDatabase
	 */
	protected $db = null;

	/**
	 * @param \Wikimedia\Rdbms\IDatabase $db
	 */
	public function __construct( $db ) {
		$this->db = $db;
	}

	/**
	 * @param ReaderParams $params
	 * @return Records[]
	 */
	public function makeData( $params ) {
		$this->data = [];

		$res = $this->db->select(
			[ 'bs_rating', 'actor' ],
			[ 'bs_rating.*', 'actor_user' ],
			$this->makePreFilterConds( $params ),
			__METHOD__,
			$this->makePreOptionConds( $params ),
			[ 'actor' => [ 'LEFT JOIN', 'actor_id = ' . Record::ACTOR ] ]
		);
		foreach ( $res as $row ) {
			$this->appendRowToData( $row );
		}

		return $this->data;
	}

	/**
	 * @param ReaderParams $params
	 * @return array
	 */
	protected function makePreFilterConds( $params ) {
		$conds = [];
		$schema = new Schema();
		$fields = array_values( $schema->getFilterableFields() );
		$filterFinder = new FilterFinder( $params->getFilter() );
		foreach ( $fields as $fieldName ) {
			$filter = $filterFinder->findByField( $fieldName );
			if ( !$filter instanceof Filter ) {
				continue;
			}
			$conds[$fieldName] = $filter->getValue();
		}
		return $conds;
	}

	/**
	 * @param ReaderParams $params
	 * @return array
	 */
	protected function makePreOptionConds( $params ) {
		$conds = [];

		$schema = new Schema();
		$fields = array_values( $schema->getSortableFields() );

		foreach ( $params->getSort() as $sort ) {
			if ( !in_array( $sort->getProperty(), $fields ) ) {
				continue;
			}
			if ( !isset( $conds['ORDER BY'] ) ) {
				$conds['ORDER BY'] = "";
			} else {
				$conds['ORDER BY'] .= ",";
			}
			$conds['ORDER BY'] .=
				"{$sort->getProperty()} {$sort->getDirection()}";
		}
		return $conds;
	}

	/**
	 * @param \stdClass $row
	 */
	protected function appendRowToData( $row ) {
		$this->data[] = new Record( (object)[
			Record::ID => $row->{Record::ID},
			Record::REFTYPE => $row->{Record::REFTYPE},
			Record::REF => $row->{Record::REF},
			Record::USERID => $this->getUserIdFromRow( $row ),
			Record::ACTOR => $row->{Record::ACTOR},
			Record::USERIP => $row->{Record::USERIP},
			Record::VALUE => $row->{Record::VALUE},
			Record::CREATED => $row->{Record::CREATED},
			Record::TOUCHED => $row->{Record::TOUCHED},
			Record::SUBTYPE => $row->{Record::SUBTYPE},
			Record::CONTEXT => $row->{Record::CONTEXT},
		] );
	}

	/**
	 * User ID is derived from the actor, falls back to the legacy column for
	 * rows that are not yet migrated
	 * @param \stdClass $row
	 * @return int|null
	 */
	protected function getUserIdFromRow( $row ) {
		if ( (int)$row->{Record::ACTOR} > 0 && $row->actor_user !== null ) {
			return (int)$row->actor_user;
		}
		return $row->{Record::USERID};
	}
}
