<?php
/**
 * 指定活动收集
 */
class Model_Admin_Gather extends Dao_Static_ActivityGather {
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
        $cardIds = explode(',', $data['gather_ids']);
        foreach ($cardIds as $cardId){
            if($data['type'] ==0){//卡牌
                $errorMeg = M('Admin_Validate')->validData([
                    'activity'=>$data['activity_id']??0,
                    'card' => $cardId
                ]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
            }else{
                $errorMeg = M('Admin_Validate')->validData([
                    'activity'=>$data['activity_id']??0,
                    'coach_card' => $cardId
                ]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
            }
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
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'activity_id'=> $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'gather_ids'=> $data['gather_ids']??(!empty($row)?$row['gather_ids']:''),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500, '修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(-500, '新增数据失败');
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
        Static_ResetData::gather($id);
    }
}
