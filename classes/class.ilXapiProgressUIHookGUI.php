<?php

require_once __DIR__ . "/../vendor/autoload.php";

/**
 * User interface hook class for XapiProgress-Plugin
 *
 * @author  Uwe Kohnle <kohnle@internetlehrer-gmbh.de>
 *
 * @version $Id$
 * @ingroup ServicesUIComponent
 */
class ilXapiProgressUIHookGUI extends ilUIHookPluginGUI {

	const TAB_REPORTS = 'reports';

	protected ilCtrl $ctrl;

	protected ilXapiProgressPlugin $pl;

	protected ilAccessHandler $access;

    protected \ILIAS\DI\Container $dic;


	function __construct() {
		global $DIC;
        $this->dic = $DIC;
		$this->ctrl = $DIC->ctrl();
		$this->pl = ilXapiProgressPlugin::getInstance();
		$this->access = $DIC->access();
    }


	/**
	 * Add a new tab 'reports' for courses which shows the report table for all the members of a
	 * course
	 */
	public function modifyGUI(string $a_comp, string $a_part, array $a_par = array()): void {
		global $ilTabs;



        if(isset($GLOBALS['tpl']) && $this->dic->offsetExists('tpl')) {


//            $urlParts = parse_url(ILIAS_HTTP_PATH . '/' . XapiProgressRouterGUI::getUrl());
//            parse_str($urlParts['query'], $queryParam);
//            $cmdClassParts = explode('\\', $queryParam['cmdClass']);
//            $queryParam['cmdClass'] = array_pop($cmdClassParts); # ('events2lrsroutergui');
//            $urlRouterQuery = http_build_query($queryParam);
//            $urlRouter = ILIAS_HTTP_PATH . '/ilias.php?' . $urlRouterQuery;

//            $this->dic->ui()->mainTemplate()->addOnLoadCode("let XapiProgressUrlRouterGUI = '" . $urlRouter . "';",1);





            $this->dic->ui()->mainTemplate()->addJavaScript('.' .
                str_replace(ILIAS_ABSOLUTE_PATH, '', dirname(__DIR__, 2)) .
                '/XapiProgress/src/js/XapiProgress.H5P.js');

        }

		if ($a_part == 'tabs') {
			if ($this->ctrl->getContextObjType() == 'crs') {
				$crsID = $this->ctrl->getContextObjId();
				if ($crsID) {
					$arr_refId = ilObject2::_getAllReferences($crsID);
					//check Permission "edit learning progress"
					$refId = array_values($arr_refId);
					if ($this->access->checkAccess("edit_learning_progress", "", $refId[0], "", $crsID)) {
						$this->ctrl->saveParameterByClass(ilXapiProgressOverviewGUI::class,'ref_id');
						//$this->ctrl->setParameterByClass(ilXapiProgressOverviewGUI::class, 'rep_crs_ref_id', $refId[0]);
						$uri = $this->ctrl->getLinkTargetByClass(array(
							ilUIPluginRouterGUI::class,
							ilXapiProgressOverviewGUI::class,
						), ilXapiProgressGUI::CMD_REPORT);
						// Write the correct course ID into the session - this is used by the report table
						$_SESSION[ilXapiProgressGUI::SESSION_KEY_IDS] = array( $crsID );
						/** @var ilTabsGUI $ilTabsGUI */
						$ilTabsGUI = $a_par['tabs'];
						$ilTabsGUI->addTab(self::TAB_REPORTS, $this->pl->txt('reports'), $uri);
						// save the tabs for reuse on the plugin pages
						// (these do not have the test gui as parent)
						// not nice, but effective
						$_SESSION[ilXapiProgressOverviewGUI::class]['TabTarget'] = $ilTabs->target;
						//$_SESSION[ilXapiProgressOverviewGUI::class]['TabSubTarget'] = $ilTabs->sub_target;
					}
				}
			}
		}
	}
//
//    /**
//     * Returns the array used to replace the html content
//     *
//     * @param string $mode
//     * @param string $html
//     * @return string[]
//     */
//    protected function uiHookResponse(string $mode = self::KEEP, string $html = ""): array
//    {
//        return ['mode' => $mode, 'html' => $html];
//    }

}
