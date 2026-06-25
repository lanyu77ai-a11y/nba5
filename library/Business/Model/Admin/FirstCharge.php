<?php

/**
 * 限时首充
 */
class Model_Admin_FirstCharge extends Dao_Static_ActivityTimeLimit {

    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityTimeLimit');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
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

        if($data['cost_type'] == 100){
            $errorMeg = M('Admin_Validate')->validData(['item'=>$data['cost']??0]);
        }else if($data['cost_type'] == 101){
            $errorMeg = M('Admin_Validate')->validData(['card'=>$data['cost']??0]);
        }else if($data['cost_type'] == 102){
            $errorMeg = M('Admin_Validate')->validData(['card_piece'=>$data['cost']??0]);
        }
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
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
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'icon' => $data['icon']??(!empty($row)?$row['icon']:''),
            'button_title' => $data['button_title']??(!empty($row)?$row['button_title']:''),
            'cost_type' => $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:''),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'expire' => $data['expire']??(!empty($row)?$row['expire']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'channel_condition' => $data['channel_condition']??(!empty($row)?$row['channel_condition']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->dao->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $id = $this->dao->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
                }
            }

            //区服限定
            $serverRelationList = json_decode($data['server_relation'], 1);
            foreach ($serverRelationList as &$info){
                $info['relation_id'] = $id;
            }
            if(empty($serverRelationList)){//全取消或未设定
                $serverRelationList = [['relation_id'=>$id]];
            }

            /** @Var Model_Admin_ServerRelation $serverRelationModel*/
            $serverRelationModel = M('Admin_ServerRelation');
            $serverRelationModel->saveData($serverRelationList, 1, $data['server_type']);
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
        Static_ResetData::firstcharge($id);
    }
}
