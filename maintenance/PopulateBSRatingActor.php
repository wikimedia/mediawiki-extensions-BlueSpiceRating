<?php

use MediaWiki\Maintenance\LoggedUpdateMaintenance;

$IP = getenv( 'MW_INSTALL_PATH' );
if ( $IP === false ) {
	$IP = __DIR__ . '/../../..';
}
require_once "$IP/maintenance/Maintenance.php";

class PopulateBSRatingActor extends LoggedUpdateMaintenance {

	public function __construct() {
		parent::__construct();
		$this->addDescription( 'Populates bs_rating.rat_actor from bs_rating.rat_userid' );
		$this->setBatchSize( 100 );
		$this->requireExtension( 'BlueSpiceRating' );
	}

	/**
	 * @return string
	 */
	protected function getUpdateKey() {
		return 'BlueSpiceRating-' . __CLASS__;
	}

	/**
	 * @return bool
	 */
	protected function doDBUpdates() {
		$dbw = $this->getPrimaryDB();
		if ( !$dbw->fieldExists( 'bs_rating', 'rat_actor', __METHOD__ ) ) {
			$this->output( "Field bs_rating.rat_actor does not exist, run update.php first\n" );
			return false;
		}
		$userIdentityLookup = $this->getServiceContainer()->getUserIdentityLookup();
		$actorNormalization = $this->getServiceContainer()->getActorNormalization();

		$updated = 0;
		$unknown = 0;
		$lastUserId = 0;
		while ( true ) {
			$userIds = $dbw->newSelectQueryBuilder()
				->select( 'rat_userid' )
				->distinct()
				->from( 'bs_rating' )
				->where( [
					'rat_actor' => 0,
					$dbw->expr( 'rat_userid', '>', $lastUserId ),
				] )
				->orderBy( 'rat_userid' )
				->limit( $this->getBatchSize() )
				->caller( __METHOD__ )
				->fetchFieldValues();
			if ( !$userIds ) {
				break;
			}
			foreach ( $userIds as $userId ) {
				$lastUserId = (int)$userId;
				$user = $userIdentityLookup->getUserIdentityByUserId( $lastUserId );
				if ( !$user ) {
					$this->output( "User with ID $lastUserId does not exist, skipping\n" );
					$unknown++;
					continue;
				}
				$actorId = $actorNormalization->acquireActorId( $user, $dbw );
				$dbw->newUpdateQueryBuilder()
					->update( 'bs_rating' )
					->set( [ 'rat_actor' => $actorId ] )
					->where( [ 'rat_userid' => $lastUserId, 'rat_actor' => 0 ] )
					->caller( __METHOD__ )
					->execute();
				$updated += $dbw->affectedRows();
			}
			$this->waitForReplication();
		}

		$this->output( "Populated rat_actor for $updated rows, $unknown unknown user IDs skipped\n" );
		return true;
	}
}

$maintClass = PopulateBSRatingActor::class;
require_once RUN_MAINTENANCE_IF_MAIN;
