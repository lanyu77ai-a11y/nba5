<?php

/**
 * 消息
 */
class Model_Admin_Message extends Dao_Static_Message {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Message');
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
            'receiver_type'=> $data['receiver_type']??(!empty($row)?$row['receiver_type']:0),
            'is_events'=> $data['is_events']??(!empty($row)?$row['is_events']:0),
            'channel_condition' => $data['channel_condition']??(!empty($row)?$row['channel_condition']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
            'is_trends_reward' => $data['is_trends_reward']??(!empty($row)?$row['is_trends_reward']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'send_time' => $data['send_time']??(!empty($row)?$row['send_time']:0),
            'send_end_time' => $data['send_end_time']??(!empty($row)?$row['send_end_time']:0),
            'reward_end_time' => $data['reward_end_time']??(!empty($row)?$row['reward_end_time']:0),
            'auto_del_time' => $data['auto_del_time']??(!empty($row)?$row['auto_del_time']:0),
            'parent_id' => $data['parent_id']??(!empty($row)?$row['parent_id']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'receiver_condition' => $data['receiver_condition']??(!empty($row)?$row['receiver_condition']:''),
            'content' => $data['content']??(!empty($row)?$row['content']:''),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $saveData['update_time'] = time();
                $bol = $this->dao->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $saveData['create_time'] = time();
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
            $serverRelationModel->saveData($serverRelationList, Constant_Param::SERVER_RELATION_MESSAGE_TYPE, $data['server_type']);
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
        Static_ResetData::message($id);
    }
}
