<?php

use munkireport\lib\Request;
use CFPropertyList\CFPropertyList;

/**
 * Firmware module class
 *
 * @package munkireport
 * @author AvB
 **/
class Firmware_controller extends Module_controller
{
    public function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }

    public function index()
    {
        echo "You've loaded the firmware module!";
    }

    public function admin()
    {
        if (! $this->authorized('global')) {
            jsonError('You need to be admin', 403);
        }

        $obj = new View();
        $obj->view('firmware_admin', [], $this->module_path.'/views/');
    }

    /**
     * Get boot_rom_outdated for widget
     *
     * @return void
     * @author tuxudo
     **/
    public function get_boot_rom_outdated()
    {
        $sql = "SELECT COUNT(CASE WHEN boot_rom_outdated IS NOT NULL THEN 1 END) AS count, boot_rom_outdated
                    FROM firmware
                    LEFT JOIN reportdata USING (serial_number)
                    ".get_machine_group_filter()."
                    GROUP BY boot_rom_outdated
                    ORDER BY count DESC";

        $out = [];
        $queryobj = new Firmware_model;
        foreach ($queryobj->query($sql) as $obj) {
            if ("$obj->count" !== "0") {
                if ($obj->boot_rom_outdated == "1"){
                    $obj->lable = "Yes";
                } else {
                    $obj->lable = "No";
                }
                $out[] = $obj;
            }
        }

        jsonView($out);
    }

    /**
     * Get ibridge_outdated for widget
     *
     * @return void
     * @author tuxudo
     **/
    public function get_ibridge_outdated()
    {
        $sql = "SELECT COUNT(CASE WHEN ibridge_outdated IS NOT NULL THEN 1 END) AS count, ibridge_outdated
                    FROM firmware
                    LEFT JOIN reportdata USING (serial_number)
                    ".get_machine_group_filter()."
                    GROUP BY ibridge_outdated
                    ORDER BY count DESC";

        $out = [];
        $queryobj = new Firmware_model;
        foreach ($queryobj->query($sql) as $obj) {
            if ("$obj->count" !== "0") {
                if ($obj->ibridge_outdated == "1"){
                    $obj->lable = "Yes";
                } else {
                    $obj->lable = "No";
                }
                $out[] = $obj;
            }
        }

        jsonView($out);
    }

    /**
     * Force data pull from firmware GitHub
     *
     * @return void
     * @author tuxudo
     **/
    public function update_cached_firmware_data()
    {
        require_post();
        if (! $this->authorized('global')) {
            jsonView(['error' => 'Not authorized'], 403);
            return;
        }

        $queryobj = new Firmware_model();

        // Get YAML from Eclectic Light Company (https://github.com/hoakleyelc/updates) GitHub repo
        $web_request = new Request();
        $options = ['http_errors' => false];
        $apple_silicon_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/applesilicon.plist', $options);

        // Check if we got results before trying all the plists
        if (strpos($apple_silicon_result, '<key>MacModel</key>') === false ){
            error_log("Unable to fetch new firmware data plist from firmware GitHub!! Using local version instead. ");
            // print_r("Unable to fetch new firmware data plist from GitHub!! Using local version instead. ");
            $yaml_result = file_get_contents(__DIR__ . '/firmware_data.yml');
            $return_status = 2;
            $cache_source = 2;
        } else {
            // print_r("Updating firmware data from GitHub. ");
            $return_status = 1;
            $cache_source = 1;

            // Get the rest of the firmware plists
            $macbook_pro_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/MacBookPro.plist', $options);
            $macbook_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/MacBook.plist', $options);
            $macbook_air_result = (string) $web_request->get('https://raw.githubusercontent.com/tuxudo/updates/main/MacBookAir.plist', $options);
            $mac_pro_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/MacPro.plist', $options);
            $mac_mini_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/Macmini.plist', $options);
            $imac_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/iMac.plist', $options);
            $imac_pro_result = (string) $web_request->get('https://raw.githubusercontent.com/hoakleyelc/updates/master/iMacPro.plist', $options);

            // Merge plists into single yaml file
            $yaml_result = array();
            foreach ([$apple_silicon_result, $macbook_pro_result, $macbook_result, $macbook_air_result, $mac_pro_result, $mac_mini_result, $imac_result, $imac_pro_result] as $firmware_plist) {

                try {
                    // Turn the plists into objects
                    $parser = new CFPropertyList();
                    $parser->parse($firmware_plist, CFPropertyList::FORMAT_XML);
                    $plist = $parser->toArray();

                    // Process each Mac in the firmware plists
                    foreach($plist as $mac_model){
                        $firmware_array = array();

                        if(array_key_exists("EFIversion", $mac_model)) {
                            $firmware_array['boot_rom_latest'] = $mac_model["EFIversion"];
                        }
                        if(array_key_exists("iBootversion", $mac_model)) {
                            $firmware_array['boot_rom_latest'] = $mac_model["iBootversion"];
                        }
                        if(array_key_exists("iBridge", $mac_model)) {
                            $firmware_array['ibridge_latest'] = $mac_model["iBridge"];
                        }
                        $yaml_result[$mac_model["MacModel"]] = $firmware_array;
                    }
                } catch (Exception $e) {
                    // Error reading firmware plist from GitHub
                }
            }

            $yaml_result = Symfony\Component\Yaml\Yaml::dump($yaml_result);
        }

        $yaml_data = (object) Symfony\Component\Yaml\Yaml::parse($yaml_result);

        // Get the current time
        $current_time = time();

        // Save new cache data to the cache table
        munkireport\models\Cache::updateOrCreate(
            [
                'module' => 'firmware',
                'property' => 'yaml',
            ],[
                'value' => $yaml_result,
                'timestamp' => $current_time,
            ]
        );
        munkireport\models\Cache::updateOrCreate(
            [
                'module' => 'firmware',
                'property' => 'source',
            ],[
                'value' => $cache_source,
                'timestamp' => $current_time,
            ]
        );
        munkireport\models\Cache::updateOrCreate(
            [
                'module' => 'firmware',
                'property' => 'last_update ',
            ],[
                'value' => $current_time,
                'timestamp' => $current_time,
            ]
        );

        // Send result
        $out = array("status"=>$return_status,"source"=>$cache_source,"timestamp"=>$current_time);
        jsonView($out);
    }

     /**
     * Pull in firmware data for all serial numbers :D
     *
     * @return void
     * @author tuxudo
     **/
    public function pull_all_firmware_data($incoming_serial = '')
    {
        if (! $this->authorized('global')) {
            jsonView(['error' => 'Not authorized'], 403);
            return;
        }

        $incoming_serial = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $incoming_serial);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $raw_serials = $_POST['serials'] ?? [];
            if (is_string($raw_serials)) {
                $decoded = json_decode($raw_serials, true);
                $serials = is_array($decoded) ? $decoded : [];
            } elseif (is_array($raw_serials)) {
                $serials = $raw_serials;
            } else {
                $serials = [];
            }
            $serials = array_values(array_filter(array_map('strval', $serials)));
            $serials = array_slice($serials, 0, 50);
            if (!$serials) {
                jsonView(['status' => 0, 'results' => [], 'error' => 'No serials']);
                return;
            }
            set_time_limit(120);

            $results = [];
            foreach ($serials as $serial) {
                $results[] = $this->process_one_firmware_serial($serial);
            }
            jsonView(['status' => 1, 'results' => $results]);
            return;
        }

        if ( $incoming_serial == ''){
            // Read-only serial list for the admin pull-all UI
            $machine = new Firmware_model();
            $filter = get_machine_group_filter();

            $sql = "SELECT machine.serial_number
                        FROM machine
                        LEFT JOIN reportdata USING (serial_number)
                        $filter";

            $out = array();
            foreach ($machine->query($sql) as $serialobj) {
                $out[] = $serialobj->serial_number;
            }

            jsonView($out);
            return;
        }

        require_post();
        jsonView($this->process_one_firmware_serial($incoming_serial));
    }

    /**
     * Rematch one serial against cached firmware YAML.
     *
     * @param string $serial
     * @return array
     */
    private function process_one_firmware_serial($serial)
    {
        $serial = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $serial);
        if ($serial === '') {
            return ['serial' => '', 'process_status' => 'Skipping machine, does not exist'];
        }

        if (!authorized_for_serial($serial)) {
            return ['serial' => $serial, 'process_status' => 'Not authorized'];
        }

        $machine = new Firmware_model();
        $sql = "SELECT machine.machine_model, machine.boot_rom_version
                    FROM machine
                    WHERE serial_number = ?";
        $query_result = $machine->query($sql, [$serial]);
        if (empty($query_result) || empty($query_result[0]->machine_model)) {
            return ['serial' => $serial, 'process_status' => 'Skipping machine, does not exist'];
        }

        $data = [];
        $data['machine_model'] = $query_result[0]->machine_model;
        $bootrom_data = $query_result[0]->boot_rom_version;
        if (! is_null($bootrom_data)){
            $data['boot_rom_version'] = explode(' ', $bootrom_data)[0];
        }

        $sql = "SELECT ibridge.ibridge_version, ibridge.hardware_model
                    FROM ibridge
                    WHERE serial_number = ?";
        $data['serial_number'] = $serial;
        $data['reprocess'] = true;

        $ibridge_data = $machine->query($sql, [$serial]);
        if (array_key_exists(0, $ibridge_data) && ! is_null($ibridge_data[0]->ibridge_version) && !strpos($ibridge_data[0]->ibridge_version, ',') === false ){
            $data['ibridge_version'] = explode(',', $ibridge_data[0]->ibridge_version)[0];
            $data['hardware_model'] = $ibridge_data[0]->hardware_model;
        }

        $firmware_process = new Firmware_model($serial);
        $ok = $firmware_process->process($data, ['skip_cache_refresh' => true]);
        if ($ok) {
            return ['serial' => $serial, 'process_status' => 'Machine processed'];
        }

        return ['serial' => $serial, 'process_status' => 'Machine not matched'];
    }

    /**
     * Returns cached YAML file
     *
     * @return cached yaml file
     * @author tuxudo
     **/
    public function get_cached_yaml()
    {
        // Retrieve cached YAML from database
        $yaml_result = munkireport\models\Cache::select('value')
                        ->where('module', 'firmware')
                        ->where('property', 'yaml')
                        ->value('value');

        header('Content-Type: text/plain');
        print_r($yaml_result);
    }

    /**
     * Reprocess serial number
     *
     * @return void
     * @author tuxudo
     **/
    public function recheck_firmware($serial)
    {
        require_post();
        // Sanitize input - fix regex pattern and validate
        $serial = preg_replace("/[^A-Za-z0-9_\-]+/", '', $serial);
        
        if (empty($serial) || !authorized_for_serial($serial)) {
            return [];
        }

        // Process the serial in the model
        $machine = new Firmware_model();
        $sql = "SELECT machine.machine_model, machine.boot_rom_version
                    FROM machine
                    WHERE serial_number = ?";

        $data = [];
        $query_result = $machine->query($sql, [$serial]);
        if (!empty($query_result)) {
            $data["machine_model"] = $query_result[0]->machine_model;
            $bootrom_data = $query_result[0]->boot_rom_version;
            if (! is_null($bootrom_data)){
                $data["boot_rom_version"] = explode (" ", $bootrom_data)[0];
            }
        }

         // Get ibrige model data
        $machine = new Firmware_model();
        $sql = "SELECT ibridge.ibridge_version, ibridge.hardware_model
                    FROM ibridge
                    WHERE serial_number = ?";

        $data["serial_number"] = $serial;
        $data["reprocess"] = true;

        $ibridge_data = $machine->query($sql, [$serial]);
        if (array_key_exists(0, $ibridge_data) && ! is_null($ibridge_data[0]->ibridge_version) && !strpos($ibridge_data[0]->ibridge_version, ',') === false ){
            $data["ibridge_version"] = explode (",", $ibridge_data[0]->ibridge_version)[0];
            $data["hardware_model"] = $ibridge_data[0]->hardware_model;
        }

        $machine->process($data);

        $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($is_ajax) {
            jsonView(['status' => 1]);
            return;
        }

        // Send people back to the client tab once serial is reprocessed
        redirect("clients/detail/$serial#tab_firmware_version-tab");
    }

    /**
     * Return JSON with information for admin page
     *
     * @return void
     * @author tuxudo
     **/
    public function get_admin_data()
    {
        $source = munkireport\models\Cache::select('value')
                        ->where('module', 'firmware')
                        ->where('property', 'source')
                        ->value('value');
        $last_update = munkireport\models\Cache::select('value')
                        ->where('module', 'firmware')
                        ->where('property', 'last_update')
                        ->value('value');

        $out = array('source' => $source,'last_update' => $last_update);
        jsonView($out);
    }

    /**
     * Retrieve data in json format
     *
     **/
    public function get_data($serial_number = '')
    {
        $firmware = new Firmware_model($serial_number);
        jsonView($firmware->rs);
    }
} // End class Firmware_controller
