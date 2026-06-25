<?php

/**
 * @Notes:球队保卫关卡
 * @Interface Model_Admin_TeamDefenseStage
 * @author: Lvzhaoxing
 * @Time: 2023/7/26   17:49
 */
class Model_Admin_TeamDefenseStage extends Dao_Static_ActivityTeamDefenseStage {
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
                break;
        }
        $errorMeg = M('Admin_Validate')->validData(['team'=>$data['team_id']??0,'npc'=>$data['npc_id']??0,'reward'=>$data['win_reward']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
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
     * [saveData 保存明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = intval($data['id']??0);
        $saveData = [
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'desc' => $data['desc']??(!empty($row)?$row['desc']:''),
            'level' => $data['level']??(!empty($row)?$row['level']:0),
            'team_id' => $data['team_id']??(!empty($row)?$row['team_id']:0),
            'next_stage_id' => $data['next_stage_id']??(!empty($row)?$row['next_stage_id']:0),
            'is_host' => $data['is_host']??(!empty($row)?$row['is_host']:0),
            'morale_ability' => $data['morale_ability']??(!empty($row)?$row['morale_ability']:0),
            'start_win_num' => $data['start_win_num']??(!empty($row)?$row['start_win_num']:0),
            'start_lose_num' => $data['start_lose_num']??(!empty($row)?$row['start_lose_num']:0),
            'bench_win_num' => $data['bench_win_num']??(!empty($row)?$row['bench_win_num']:0),
            'bench_lose_num' => $data['bench_lose_num']??(!empty($row)?$row['bench_lose_num']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'npc_id' => $data['npc_id']??(!empty($row)?$row['npc_id']:0),
            'win_reward' => $data['win_reward']??(!empty($row)?$row['win_reward']:0),
            'add_weight' => $data['add_weight']??(!empty($row)?$row['add_weight']:0),
            'fixed_drop_ratio' => $data['fixed_drop_ratio']??(!empty($row)?$row['fixed_drop_ratio']:0),
        ];
    	if(!empty($row)){
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500,'修改数据失败');
            }
        }else{
            if(!empty($id)){//没有复合主键，只能根据id拿
                $saveData['id'] = $data['id'];
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(-500,'插入数据失败');
            }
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
        Static_ResetData::teamdefensestage($id);
    }
}
