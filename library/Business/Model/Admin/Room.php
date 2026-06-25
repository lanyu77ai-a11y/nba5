<?php

/**
 * 范特西房间
 */
class Model_Admin_Room extends Dao_Static_Cross_FantasyRoom {

    private  $state = 1;

    public function __construct() {
        parent::__construct();
    }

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
                if($row['close_time']>0){
                    E(-500, '房间已关闭不能修改');
                }
                break;
        }
    }

    /**
     * [saveDataBatch 批量复制新增]
     * @param $data
     * @param $row
     * @Author: Lvzhaoxing
     * @Time: 2023/10/16   17:48
     */
    public function saveDataBatch($data){
        $list = json_decode($data['data'], true);
        $this->beginTransaction();
        $ids = [];
        try {
            foreach ($list as $info){
                $row = [];
                $info['_action'] = $data['_action'];
                $this->validData($info, $row);
                $ids[] = $this->saveData($info, $row)['id'];
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$ids];
    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'id' => $id,
            'title_id' => $data['title_id']??(!empty($row)?$row['title_id']:''),
            'match_date' => $data['match_date']??(!empty($row)?$row['match_date']:0),
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'num_type' => $data['num_type']??(!empty($row)?$row['num_type']:0),
            'player_max_num' => $data['player_max_num']??(!empty($row)?$row['player_max_num']:0),
            'max_num' => $data['max_num']??(!empty($row)?$row['max_num']:0),
            'is_same_rank' => $data['is_same_rank']??(!empty($row)?$row['is_same_rank']:0),
            'ticket_type' => $data['ticket_type']??(!empty($row)?$row['ticket_type']:0),
            'ticket_item_id' => $data['ticket_item_id']??(!empty($row)?$row['ticket_item_id']:0),
            'ticket_num' => $data['ticket_num']??(!empty($row)?$row['ticket_num']:999999999),
            'reward_id' => $data['reward_id']??(!empty($row)?$row['reward_id']:0),
            'is_auto_create' => $data['is_auto_create']??(!empty($row)?$row['is_auto_create']:0),
            'is_open' => $data['is_open']??(!empty($row)?$row['is_open']:0),
            'is_lock' => $data['is_lock']??(!empty($row)?$row['is_lock']:0),
            'is_private' => $data['is_private']??(!empty($row)?$row['is_private']:0),
            'is_prize_dynamic' => $data['is_prize_dynamic']??(!empty($row)?$row['is_prize_dynamic']:0),
            'min_num' => $data['min_num']??(!empty($row)?$row['min_num']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'stake_time' => $data['stake_time']??(!empty($row)?$row['stake_time']:0),
            'stake_end_time' => $data['stake_end_time']??(!empty($row)?$row['stake_end_time']:0),
            'team_index_id' => $data['team_index_id']??(!empty($row)?$row['team_index_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'is_recommend' => $data['is_recommend']??(!empty($row)?$row['is_recommend']:0),
            'recommend_sort' => $data['recommend_sort']??(!empty($row)?$row['recommend_sort']:0),
            'label' => $data['label']??(!empty($row)?$row['label']:''),
            'stake_num' => $data['stake_num']??(!empty($row)?$row['stake_num']:0),
            'player_num' => $data['player_num']??(!empty($row)?$row['player_num']:0),
            'is_novice' => $data['is_novice']??(!empty($row)?$row['is_novice']:0),
            'match_id_1' => $data['match_id_1']??(!empty($row)?$row['match_id_1']:0),
            'match_id_2' => $data['match_id_2']??(!empty($row)?$row['match_id_2']:0),
            'match_id_3' => $data['match_id_3']??(!empty($row)?$row['match_id_3']:0),
            'match_id_4' => $data['match_id_4']??(!empty($row)?$row['match_id_4']:0),
            'match_id_5' => $data['match_id_5']??(!empty($row)?$row['match_id_5']:0),
            'match_id_6' => $data['match_id_6']??(!empty($row)?$row['match_id_6']:0),
            'match_id_7' => $data['match_id_7']??(!empty($row)?$row['match_id_7']:0),
            'match_id_8' => $data['match_id_8']??(!empty($row)?$row['match_id_8']:0),
            'match_id_9' => $data['match_id_9']??(!empty($row)?$row['match_id_9']:0),
            'match_id_10' => $data['match_id_10']??(!empty($row)?$row['match_id_10']:0),
            'match_id_11' => $data['match_id_11']??(!empty($row)?$row['match_id_11']:0),
            'match_id_12' => $data['match_id_12']??(!empty($row)?$row['match_id_12']:0),
            'match_id_13' => $data['match_id_13']??(!empty($row)?$row['match_id_13']:0),
            'match_id_14' => $data['match_id_14']??(!empty($row)?$row['match_id_14']:0),
            'match_id_15' => $data['match_id_15']??(!empty($row)?$row['match_id_15']:0),
            'match_id_16' => $data['match_id_16']??(!empty($row)?$row['match_id_16']:0),
            'match_id_17' => $data['match_id_17']??(!empty($row)?$row['match_id_17']:0),
            'match_id_18' => $data['match_id_18']??(!empty($row)?$row['match_id_18']:0),
            'match_id_19' => $data['match_id_19']??(!empty($row)?$row['match_id_19']:0),
            'match_id_20' => $data['match_id_20']??(!empty($row)?$row['match_id_20']:0),
            'period' => $data['period']??(!empty($row)?$row['period']:0),
            'remain_minute' => $data['remain_minute']??(!empty($row)?$row['remain_minute']:0),
            'force_source' => $data['force_source']??(!empty($row)?$row['force_source']:''),
            'king_stage_id' => $data['king_stage_id']??(!empty($row)?$row['king_stage_id']:0),
        ];
        $this->beginTransaction();
        try {
            M('Admin_ActivityDetail')->validData($data);
            $saveData['team_index_id'] = M('Admin_RoomTeamIndex')->saveData($saveData)['id'];
            if (!empty($row)) {//编辑或者同步存在数据
                $saveData['update_time'] = time();
                if ($row['state'] != $saveData['state'] && $saveData['state'] == 0) {//首次关闭房间
                    $this->state = 0;
                }
                $bol = $this->update($saveData, "id=?", [$id]);
                if ($bol === false) {
                    throw new Exception("修改数据失败");
                }
            } else {
                $saveData['create_time'] = time();
                if (!empty($data['id'])) {//自定义ID
                    $saveData['id'] = $id;
                }
                $id = $this->insert($saveData);
                if (!$id) {
                    throw new Exception("新增数据失败");
                }
            }
            $this->commit();
        }catch (Exception $e) {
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
        Static_ResetData::fantasyroom($id, $this->state);
        M('User_FantasyRoom')->cronUpdateFantasyRoomList();
    }
}
