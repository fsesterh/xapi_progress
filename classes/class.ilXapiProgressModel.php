<?php
use function Sabre\Uri\split;

/**
 * Class ilXapiProgressModel: Each report must implement its own model which extends this class.
 *
 */
abstract class ilXapiProgressModel {

	protected ilDBInterface $db;
	protected ilXapiProgressPlugin $pl;
	protected ilObjUser $user;
	protected ilAccessHandler $access;
	protected ilLogger $log;

	public function __construct() {
		global $DIC;
		$this->db = $DIC->database();
		$this->pl = ilXapiProgressPlugin::getInstance();
		$this->user = $DIC->user();
		$this->access = $DIC->access();
		$this->log = ilLoggerFactory::getRootLogger(); // gibts da was fuer plugins?
	}


	abstract public function getSearchData(array $filters);


	abstract public function getReportData(array $ids, array $filters);


	/**
	 * Return all the ref-ids (of Categories) where the current user can administrate users
	 */
	protected function getRefIdsWhereUserCanAdministrateUsers() : array
    {
		$sql = 'SELECT DISTINCT time_limit_owner FROM usr_data';
		$set = $this->db->query($sql);
		$refIds = array();
		while ($rec = $this->db->fetchAssoc($set)) {
			$refIds[] = $rec['time_limit_owner'];
		}
		foreach ($refIds as $k => $refId) {
			if (!$this->access->checkAccess('read_users', '', $refId)) {
				unset($refIds[$k]);
			}
		}

		return $refIds;
	}


	/**
	 * Build records from SQL Query string
	 */
	protected function buildRecords(string $sql) : array
    {
        $sql = preg_replace('/[ ]{2,}|[\t]|[\n]/', ' ', trim($sql));
		$result = $this->db->query($sql);
		$return = array();
		while ($rec = $this->db->fetchAssoc($result)) {
			$return[] = $rec;
		}

		return $return;
	}


	/**
	 * for_sub_objects - flag if it should say object_grade or just grade
	 */
	protected function getLPMark(int $obj_id, int $usr_id, array &$v, bool $for_sub_objects = false):void
    {
		$result = $this->db->queryF("SELECT mark,u_comment FROM ut_lp_marks WHERE obj_id=%s AND usr_id=%s", [ "integer", "integer" ], [
			$obj_id,
			$usr_id
		])->fetchAssoc();

		$prefix = $for_sub_objects ? 'object_' : '';

		if ($result) {
			$v[$prefix . "grade"] = $result["mark"];
			$v[$prefix . "comments"] = $result["u_comment"];
		} else {
			$v[$prefix . "grade"] = "";
			$v[$prefix . "comments"] = "";
		}
	}

	protected function buildTempTableWithUserAssignments(string $table_name) : void
    {
		$q = "DROP TABLE IF EXISTS $table_name";
		$this->db->manipulate($q);

		$q = "CREATE TEMPORARY TABLE IF NOT EXISTS $table_name AS (
				SELECT DISTINCT object_reference.ref_id AS ref_id, rbac_ua.usr_id AS user_id, orgu_path_storage.path AS path
					FROM rbac_ua
					JOIN  rbac_fa ON rbac_fa.rol_id = rbac_ua.rol_id
					JOIN object_reference ON rbac_fa.parent = object_reference.ref_id
					JOIN object_data ON object_data.obj_id = object_reference.obj_id
					JOIN orgu_path_storage ON orgu_path_storage.ref_id = object_reference.ref_id
				WHERE object_data.type = 'orgu' AND object_reference.deleted IS NULL
			);";
		$this->db->manipulate($q);
	}


    public function refreshDataFromLRS() : void
    {
		global $DIC;
		$limit = (string) ilXapiProgressConfig::LRS_STATEMENT_LIMIT;
		$lrs = ilXapiProgressPlugin::getLrsType();
//            $lrs = new ilCmiXapiLrsType($lrsTypeId);
		$crsRefId = $_GET['ref_id'];
		$activityId = urlencode($this->getActivityIdForRefId($crsRefId));
		$statementUrl = $lrs->getLrsEndpointStatementsLink();
		$basicAuth = $lrs->getBasicAuth();
		$lastStored = $this->getLastStored($crsRefId);
		$this->log->log("lastStored: " . $lastStored);
		// get all data
		// asc not desc
		if ($lastStored == "") {
			$url = "{$statementUrl}?activity={$activityId}&related_activities=true&ascending=true&limit={$limit}";
		} else { // get all since lastStored
			$url = "{$statementUrl}?activity={$activityId}&related_activities=true&ascending=true&limit={$limit}&since=".urlencode($lastStored);
		}
		$this->log->log($url);

		// ToDo: update setup
		include_once './Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/XapiProgress/classes/class.ilXapiProgressRequest.php';
		
		$req = new ilXapiProgressRequest($basicAuth);
		$body = $req->queryReport($url);
		$this->getFullData($body, $statementUrl, $crsRefId, $lrs->getTypeId(), $req);
		// write to file
		//file_put_contents("{$this->pl->getDirectory()}/data/{$crsRefId}.js","const statements={$this->getData($crsRefId)};");
    }

	private function getFullData(string $body, string $statementUrl, int $crsRefId, int $lrsTypeId, $req): void {
		try {
			$obj = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
			if (count($obj->statements) == 0) {
				$this->log->log("no statments found");
				return;
			}
		}
		catch (\JsonException $exception) {
			$this->log->error($exception->getMessage());
			$this->log->error($body);
			return;
		}
		
		$lastStored = $obj->statements[0]->stored;
		$lastStatementDateTime = ilCmiXapiDateTime::fromXapiTimestamp($lastStored)->get(IL_CAL_DATETIME);
		$ret = preg_match('/(\.\d+)Z$/', $lastStored, $matches);
		if ($ret == 1) {
			$lastStatementDateTime .= $matches[1];
		}
		$this->storeStatements($lastStatementDateTime, $lastStored, $crsRefId, $lrsTypeId, $obj);
		
		if (!empty($obj->more)) {
			$more = explode("?",$obj->more);
			if (count($more) != 2) {
				$this->log->error("wrong format: {$obj->more}");
				return;
			}
			$url = "{$statementUrl}?{$more[1]}";
			$body = $req->queryReport($url);
			$this->getFullData($body, $statementUrl, $crsRefId, $lrsTypeId, $req);
		}
	}
	
	private function getActivityIdForRefId(int $refId): string
    {
		$objId = ilObject::_lookupObjId($refId);
		$objType = ilObject::_lookupType($objId);
		return ilLink::_getLink($refId, $objType) . "&obj_id_lrs=" . $objId;
	}

	private function storeStatements(string $lastStatementDateTime, string $lastStored, int $crsRefId, int $lrsTypeId, $obj): void
	{
		global $DIC;
        $ilDB = $DIC->database();
		$id = $ilDB->nextId('xapip_data');
        $ilDB->insert('xapip_data', array(
            'id' => array('integer', $id),
			'crs_id' => array('integer', $crsRefId),
            'lrs_type_id' => array('integer', $lrsTypeId),
            'until' => array('timestamp', $lastStatementDateTime),
            'data' => array('text', json_encode($obj->statements)),
            'stored' => array('text', $lastStored)
        ));
	}

	private function getLastStored(int $crsId): string
	{
		global $DIC;
        $ilDB = $DIC->database();
		$query = "SELECT stored FROM xapip_data WHERE crs_id=" . $crsId . " ORDER by id DESC";
        $result = $ilDB->query($query);
        $row = $ilDB->fetchAssoc($result);
		if ($row != null) {
			return $row['stored'];
		} else {
			return "";
		}
	}

	private function normalizeData($dataRow) : void
    {
		$ret = array();
		try {
			$obj = json_decode($dataRow, false, 512, JSON_THROW_ON_ERROR);
			if (count($obj->statements) == 0) {
				$this->log->log("no statments found");
				return;
			}
		}
		catch (\JsonException $exception) {
			$this->log->error($exception->getMessage());
			$this->log->error($dataRow);
			return;
		}
		$this->log->log(var_export($obj,true));
	}
	
	public static function getData(int $crsId): string
	{
		global $DIC;
        $ilDB = $DIC->database();
		$query = "SELECT data FROM xapip_data WHERE crs_id=" . $crsId . " ORDER by id DESC";
        $result = $ilDB->query($query);
		$data = "";
        while ($row = $ilDB->fetchAssoc($result)) {
			//$normalizedData = $this->normalizeData($row["data"]);
			$d = ltrim($row["data"],"[");
			$d = rtrim($d,"]");
			$data .= $d.",";
		};
		$data = rtrim($data,",");
		$ret = "[" . $data . "]";
		return $ret;
	}

}
