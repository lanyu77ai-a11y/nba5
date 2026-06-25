<?php

/**
 * 限时联赛
 */
class Model_Admin_DeadlineSeason extends Dao_Static_DeadlineSeason {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->findById($data['id']??0);
        switch ($data['_action']){
            case 'add':
            case 'copy':
                if(!empty($row)){
                    E(-500,'当前ID已被占用：'.$data['id']);
                }
                break;
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
            case 'sync'://存在则修改，不存在则新增
                break;
        }
    }

    /**
     * [saveData 保存活动数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'period' => $data['period']??(!empty($row)?$row['period']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'condition' => $data['condition']??(!empty($row)?$row['condition']:''),
            'coach_condition' => $data['coach_condition']??(!empty($row)?$row['coach_condition']:''),
            'quality_intro' => $data['quality_intro']??(!empty($row)?$row['quality_intro']:''),
            'ability_intro' => $data['ability_intro']??(!empty($row)?$row['ability_intro']:''),
            'min_ability' => $data['min_ability']??(!empty($row)?$row['min_ability']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'list_image' => $data['list_image']??(!empty($row)?$row['list_image']:''),
            'detail_image' => $data['detail_image']??(!empty($row)?$row['detail_image']:''),
            'is_cross' => $data['is_cross']??(!empty($row)?$row['is_cross']:0),
            'npc_template_id' => $data['npc_template_id']??(!empty($row)?$row['npc_template_id']:0),
            'reward_template_id' => $data['reward_template_id']??(!empty($row)?$row['reward_template_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'trigger_gift_sub_type' => $data['trigger_gift_sub_type']??(!empty($row)?$row['trigger_gift_sub_type']:0),
            'uptime' => tt_time(),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $id = $this->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增活动失败");
                }
            }
            $detailData = json_decode($data['detail_data'], true);
            if(!empty($detailData)){//detail数据
                $seasonRewardRow = Dao('Static_SeasonReward')->find('season_type=? and season_level=?',[$detailData[0]['season_type'], $data['reward_template_id']]);
                foreach ($detailData as $key => $value) {
                    if(empty($seasonRewardRow)){//不存在则新增
                        $value['id'] = 0;
                    }
                    M('Admin_SeasonReward')->validData($value);
                    M('Admin_SeasonReward')->saveData($value);
                }
            }
            $detailData = json_decode($data['season_npc_detail_data'], true);
            if(!empty($detailData)){
                $seasonNpcRow = Dao('Static_SeasonNpc')->find('season_type=? and season_level=?',[$detailData[0]['season_type'], $data['npc_template_id']]);
                foreach ($detailData as $key => $value) {
                    if(empty($seasonNpcRow)){//不存在则新增
                        $value['id'] = 0;
                    }
                    M('Admin_SeasonNpc')->validData($value);
                    M('Admin_SeasonNpc')->saveData($value);
                }
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$id];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::deadlineSeason($id);
        $row = $this->findById($id);
        $seasonNpcRow = Dao('Static_SeasonNpc')->find('season_type=? and season_level=?',[2, $row['npc_template_id']]);
        M('Admin_SeasonNpc')->clearCache($seasonNpcRow['id']);
        $seasonRewardRow = Dao('Static_SeasonReward')->find('season_type=? and season_level=?',[2, $row['reward_template_id']]);
        M('Admin_SeasonReward')->clearCache($seasonRewardRow['id']);
        if($row['state'] == 0){//释放阵容
            if(empty($row['period'])){
                return true;
            }
            if(strtotime(date('Ymd')) >= strtotime($row['period'])){//已开始不释放
                return true;
            }
            $playerDeadlineList = Dao('Game_PlayerDeadlineSeasonPeriod')->query('period=? and deadline_season_id=? and period>?', [$row['period'], $row['id'], 0]);
            foreach ($playerDeadlineList as $playerDeadlineRow){
                Redis('Lineup')->triggerReleaseLineup($playerDeadlineRow['player_id'], $playerDeadlineRow['lineup_id']);
            }
        }
    }
}
