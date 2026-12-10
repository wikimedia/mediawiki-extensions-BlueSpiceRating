<?php

namespace BlueSpice\Rating\Hook\UserMergeAccountFields;

use BlueSpice\DistributionConnector\Hook\UserMergeAccountFields;

class MergeRatingDBFields extends UserMergeAccountFields {

	protected function doProcess() {
		$this->updateFields[] = [
			'bs_rating',
			'rat_userid',
			'rat_userip',
			'actorId' => 'rat_actor',
			'actorStage' => SCHEMA_COMPAT_WRITE_BOTH | SCHEMA_COMPAT_READ_NEW
		];
	}

}
