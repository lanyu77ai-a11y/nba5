<?php

/**
 * @Desc:战报
 * @Time: 2023/10/26   15:36
 */
class Model_Redis_FightReport extends Model_Redis_Base {
    const TMP_KEY                    = 'fight_report';

    /**
     * 获取战报
     * @param   $reportId  int      战报id
     * @param   $fields    array    一定要包含period字段
     * @return  array|bool|int|string
     */
    public function getFightReport($reportId, array $fields){
        $key = tt_create_rkey(array(self::TMP_KEY, $reportId));
        $this->redis->setTmpDb();
        $result = $this->redis->hMGet($key, $fields);
        if (empty($result['period'])) {
            //从mysql取数据
            $dbResult = Dao('Log_FightReport')->findById($reportId, $fields);
            if ($dbResult) {
                $result = $dbResult;
                $this->redis->hMSet($key, $result);
                //设置20分钟有效期
                $this->redis->expire($key, 1200);
            }else{
                //从mysql vip取数据
                $dbResult = Dao('Log_FightReportVip')->findById($reportId, $fields);
                if ($dbResult) {
                    $result = $dbResult;
                    $this->redis->hMSet($key, $result);
                    //设置20分钟有效期
                    $this->redis->expire($key, 1200);
                }
            }
        }
        $this->redis->resetDb();
        return $result;
    }
}
