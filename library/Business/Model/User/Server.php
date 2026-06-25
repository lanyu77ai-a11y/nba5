<?php
class Model_User_Server extends Model_User_Base
{

    public function getNewServer($seasonLevel)
    {
        $limitLevel = (int)$seasonLevel;
        $seasonSql = "SELECT p.`server_id` 
                      FROM `player_season` ps 
                      JOIN `player` p ON ps.`player_id` = p.id 
                      WHERE ps.`type` = 1 AND p.`is_merge_out` = 0 AND p.`cancel_time` = 0 AND p.server_id > 0 AND p.original_server_id = p.server_id
                      GROUP BY p.`server_id` 
                      HAVING MAX(ps.`max_level`) < {$limitLevel}";

        $ableServerSqlList = Dao("Game_PlayerSeason")->querySql($seasonSql);

        $ableServerList = array();
        if ($ableServerSqlList) {
            foreach ($ableServerSqlList as $ableRow) {
                $ableServerList[] = $ableRow['server_id'];
            }
        }
        return $ableServerList;
    }
}
