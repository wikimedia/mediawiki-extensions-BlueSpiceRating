<?php

namespace BlueSpice\Rating\Privacy;

use BlueSpice\Privacy\IPrivacyHandler;
use MediaWiki\Status\Status;
use MediaWiki\User\User;
use Wikimedia\Rdbms\IDatabase;

class Handler implements IPrivacyHandler {
	/**
	 * @var IDatabase
	 */
	protected $db;

	/**
	 * @param IDatabase $db
	 */
	public function __construct( IDatabase $db ) {
		$this->db = $db;
	}

	/**
	 * @param string $oldUsername
	 * @param string $newUsername
	 * @return Status
	 */
	public function anonymize( $oldUsername, $newUsername ) {
		$this->db->update(
			'bs_rating',
			[ 'rat_userip' => $newUsername ],
			[ 'rat_userip' => $oldUsername ],
			__METHOD__
		);
		return Status::newGood();
	}

	/**
	 * @param User $userToDelete
	 * @param User $deletedUser
	 * @return Status
	 */
	public function delete( User $userToDelete, User $deletedUser ) {
		$this->anonymize( $userToDelete->getName(), $deletedUser->getName() );

		if ( $userToDelete->getActorId() ) {
			$this->db->update(
				'bs_rating',
				[
					'rat_userid' => $deletedUser->getId(),
					'rat_actor' => $deletedUser->getActorId()
				],
				[ 'rat_actor' => $userToDelete->getActorId() ],
				__METHOD__
			);
		}

		return Status::newGood();
	}

	/**
	 * @param array $types
	 * @param string $format
	 * @param User $user
	 * @return Status
	 */
	public function exportData( array $types, $format, User $user ) {
		// Where is Rating used?
		return Status::newGood( [] );
	}
}
