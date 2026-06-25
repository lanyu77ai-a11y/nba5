<?php
/**
 * 守护进程
 */
class DaemonController extends Parent_Controller_CliCommon {
    /**
     * 重启守护进程
     */
    public function restartAction() {
        //monitor, crontab 监控只开1个
        $services = array('monitor' => 1, 'crontab' => 1);
        $services += C('DAEMON.services');
        $serviceGroupNums = C('DAEMON.group_nums');
        $serviceGroupId = C('DAEMON.group_id');
        if(empty($serviceGroupNums)) {
            $serviceGroupNums = array();
        }
        if(empty($serviceGroupId)) {
            $serviceGroupId = 0;
        }
        $request = $this->getRequest();
        $startService = $_SERVER['argv'][2] ?? '';
        $startNum = $_SERVER['argv'][3] ?? 0;
        if($startService && $startNum) {
            if(isset($services[$startService])) {
                $this->start($startService, $startNum - 1);
            }
            else {
                echo "cmd not exists";
            }
        }
        else {
            echo "启动时间:".date('Y-m-d H:i:s')."\n";
            //主进程重启才需要生成数据库配置文件
            echo "生成需要同步的数据表字段\n";
            $this->makeTablesMap();
            echo "生成需要同步的数据表字段完成\n";

            $logDir = DAEMON_LOG_PATH;
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            $cmd = C('PHP_EXEC')." ".$_SERVER['argv'][0]." \"".$_SERVER['argv'][1]."\"";
            foreach($services as $service => $totalNum) {
                if(!empty($serviceGroupId) && $serviceGroupId != 1 && empty($serviceGroupNums[$service])) {
                    continue;
                }

                if($startService && $startService != $service) {
                    continue;
                }

                if(!empty($serviceGroupNums[$service])) {
                    $num = (int)ceil($totalNum / $serviceGroupNums[$service]);
                } else {
                    $num = $totalNum;
                }

                if(in_array($service, array('queue_tracer'))) {
                    $nodes = C('REDIS.QUEUE_NODES');
                    if($nodes) {
                        $nodeCount = count($nodes);
                    } else {
                        $nodeCount = 1;
                    }
                    if($num % $nodeCount) {
                        $num = $nodeCount * ceil($num / $nodeCount);
                    }
                }

                $findCmd = "ps -ef | grep -i ".$request->getControllerName()." | grep -i ".$request->getActionName()." | grep '".$_SERVER['argv'][0]."' | grep -w ".$service." | grep -v grep | awk '{print \$2}'";
                $execCmd = "i=0\nwhile((i<30));do\n    pids=`".$findCmd . "`\n    if [ \"\${#pids}\" -gt 0 ];then\n        if [ \"\$i\" -eq 0 ];then\n                kill \$pids\n        fi\n        sleep 2\n    else\n        break\n    fi\n    let i++\ndone\nif [ \"\$i\" -ge 30 ]; then\n    echo -e \"\\e[1;33;41m ".$service."关闭失败!!!! \\e[0m\"\nfi\n";

                $serviceStarNum = 0;
                if(!empty($serviceGroupId) && !empty($serviceGroupNums[$service])) {
                    $serviceStarNum = ($serviceGroupId - 1) * $num;
                }
                for($i = 0; $i < $num; $i++) {
                    $echo = date('Y-m-d H:i:s')." {$service}\(".($serviceStarNum+$i+1)."\)启动成功";
                    $execCmd .= "nohup $cmd ".$service." ".($serviceStarNum+$i+1)." >> {$logDir}{$service}.log 2>&1 &\necho ".$echo." >> {$logDir}daemon.log\necho {$echo}\n";
                }

                $result = shell_exec($execCmd);
                if(!empty($result)) {
                    echo $result;
                }
            }
        }
    }

    /**
     * 关闭进程
     */
    public function stopAction() {
        $request = $this->getRequest();
        $findCmd = "ps -ef | grep -i ".$request->getControllerName()." | grep -i restart | grep -w '".$_SERVER['argv'][0]."' | grep -v grep | awk '{print \$2}'";
        $execCmd = "i=0\nwhile((i<30));do\n    pids=`".$findCmd . "`\n    if [ \"\${#pids}\" -gt 0 ];then\n        if [ \"\$i\" -eq 0 ];then\n                kill \$pids\n        fi\n        sleep 1\n    else\n        break\n    fi\n    let i++\ndone\n\nif [ \"\$i\" -ge 30 ]; then\n    echo -e \"\\e[1;33;41m 关闭失败!!!! \\e[0m\"\nfi";
        $result = shell_exec($execCmd);
        if(!empty($result)) {
            echo $result;
        }
    }

    /**
     * 开启监控服务
     * @param $service
     * @param $mod
     */
    private function start($service, $mod) {
        if($service != 'monitor') {
            //指定服务使用主库,如果都没指定,则全部使用主库
            $masterServices = C('DAEMON.master_services');
            if (!empty($masterServices)) {
                if (isset($masterServices[$service])) {
                    C('REDIS.SLAVES', array(C('REDIS.MASTER')));
                    C('SOLID_REDIS.SLAVES', array(C('SOLID_REDIS.MASTER')));
                    C('CROSS.SLAVES', array(C('CROSS.MASTER')));
                }
            } else {
                C('REDIS.SLAVES', array(C('REDIS.MASTER')));
                C('SOLID_REDIS.SLAVES', array(C('SOLID_REDIS.MASTER')));
                C('CROSS.SLAVES', array(C('CROSS.MASTER')));
            }
        }
        switch ($service) {
            case 'monitor':
                Yaf_Loader::import(QUEUE_PATH.'Monitor.php');
                $obj = new Monitor();
                $obj->run($this->getRequest(), $_SERVER['argv'][0]);
                break;
            case 'sync_mysql':
                Yaf_Loader::import(QUEUE_PATH.'SyncMysql.php');
                $obj = new SyncMysql();
                $obj->run($mod);
                break;
            case 'crontab':
                Yaf_Loader::import(QUEUE_PATH.'Crontab.php');
                $obj = new Crontab();
                $obj->run();
                break;
            case 'queue_log':
                Yaf_Loader::import(QUEUE_PATH.'QueueLog.php');
                $obj = new QueueLog();
                $obj->run();
                break;
            case 'queue_tracer':
                Yaf_Loader::import(QUEUE_PATH.'QueueTracer.php');
                $obj = new QueueTracer();
                $obj->run($mod);
                break;
            case 'queue_timer':
                Yaf_Loader::import(QUEUE_PATH.'QueueTimer.php');
                $obj = new QueueTimer();
                $obj->run($mod);
                break;
            case 'queue_statistic':
                Yaf_Loader::import(QUEUE_PATH.'QueueStatistic.php');
                $obj = new QueueStatistic();
                $obj->run($mod);
                break;
            case 'queue_reload':
                Yaf_Loader::import(QUEUE_PATH.'QueueReload.php');
                $obj = new QueueReload();
                $obj->run($mod);
                break;
            case 'queue_season':
                Yaf_Loader::import(QUEUE_PATH.'QueueSeason.php');
                $obj = new QueueSeason();
                $obj->run($mod);
                break;
            case 'queue_season_statistic':
                Yaf_Loader::import(QUEUE_PATH.'QueueSeasonStatistic.php');
                $obj = new QueueSeasonStatistic();
                $obj->run($mod);
                break;
            case 'queue_player':
                Yaf_Loader::import(QUEUE_PATH.'QueuePlayer.php');
                $obj = new QueuePlayer();
                $obj->run($mod);
                break;
            case 'queue_flag':
                Yaf_Loader::import(QUEUE_PATH.'QueueFlag.php');
                $obj = new QueueFlag();
                $obj->run($mod);
                break;
            case 'queue_boss':
                Yaf_Loader::import(QUEUE_PATH.'QueueBoss.php');
                $obj = new QueueBoss();
                $obj->run($mod);
                break;
            case 'queue_socket':
                Yaf_Loader::import(QUEUE_PATH.'QueueSocket.php');
                $obj = new QueueSocket();
                $obj->run($mod);
                break;
            case 'queue_fantasy':
                Yaf_Loader::import(QUEUE_PATH.'QueueFantasy.php');
                $obj = new QueueFantasy();
                $obj->run($mod);
                break;
            case 'queue_subscription':
                Yaf_Loader::import(QUEUE_PATH.'QueueSubscription.php');
                $obj = new QueueSubscription();
                $obj->run($mod);
                break;
            case 'queue_fight':
                Yaf_Loader::import(QUEUE_PATH.'QueueFight.php');
                $obj = new QueueFight();
                $obj->run($mod);
                break;
            case 'queue_match_score':
                Yaf_Loader::import(QUEUE_PATH.'QueueMatchScore.php');
                $obj = new QueueMatchScore();
                $obj->run($mod);
                break;
            case 'sync_cross_mysql':
                if (!C('IS_CROSS_SERVER')) {
                    break;
                }
                Yaf_Loader::import(QUEUE_PATH.'SyncCrossMysql.php');
                $obj = new SyncCrossMysql();
                $obj->run($mod);
                break;
            case 'queue_merge':
                Yaf_Loader::import(QUEUE_PATH.'QueueMerge.php');
                $obj = new QueueMerge();
                $obj->run($mod);
                break;
	    case 'queue_simulate':
                Yaf_Loader::import(QUEUE_PATH.'QueueSimulate.php');
                $obj = new QueueSimulate();
                $obj->run($mod);
                break;
        }
    }

    /**
     * 生成数据表字段Map
     */
    private function makeTablesMap() {
        foreach ([
            ['REDIS_SYNC_TABLES', 'MYSQL.DEFAULT', 'TableFields'],
                     ['REDIS_SYNC_CROSS_TABLES', 'MYSQL.CROSS', 'CrossTableFields']] as $values) {
            $syncTables = C($values[0]);
            $mysql = DB(C($values[1]));
            $tables = array();
            $tempTables = $mysql->querySql("SHOW TABLES");
            $content = "<?php\n";
            if($tempTables) {
                foreach($tempTables as $tableNames) {
                    foreach($tableNames as $tableName) {
                        if(!isset($syncTables[$tableName])) {
                            continue;
                        }
                        $tables[$tableName] = array(
                            'fields' => array(),
                            'primaries' => array(),
                            'conditions' => array(),
                        );
                    }
                }

                foreach($tables as $tableName => &$map) {
                    $tempColumns = $mysql->querySql("SHOW COLUMNS FROM `{$tableName}`");
                    foreach($tempColumns as $columns) {
                        $field = $columns['Field'];
                        $map['fields'][$field] = $field;
                    }

                    $primaryFields = array();
                    $tempIndexes = $mysql->querySql("SHOW INDEX FROM `{$tableName}`");
                    foreach($tempIndexes as $index) {
                        $indexType = $index['Key_name'];
                        if($indexType == 'PRIMARY') {
                            $field = $index['Column_name'];
                            $seq = $index['Seq_in_index'];
                            $primaryFields[$seq] = $field;
                        }
                    }

                    if($primaryFields) {
                        ksort($primaryFields);
                        $primaryFields = array_values($primaryFields);
                        foreach ($primaryFields as $primaryField) {
                            $map['primaries'][] = $primaryField;
                            $map['conditions'][] = $primaryField . ' = ?';
                        }
                    }
                }
            }

            $content .= "return ".var_export($tables, true).";";

            $fileName = DAEMON_LOG_PATH.$values[2].'.php';
            if(file_exists($fileName) && !is_writable($fileName)) {
                chmod($fileName, 777);
            }

            if(!file_put_contents($fileName, $content)) {
                echo $fileName."文件写入失败\n";
            }
        }
    }
}
