<?php

/**
 * 巨星时刻阶段
 */
class Model_Admin_MomentStage extends Dao_Static_ActivityMomentStage {
    private $maxId = 1000001;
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
        $errorMeg = M('Admin_Validate')->validData(['moment'=>$data['moment_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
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
            'moment_id' => $data['moment_id']??(!empty($row)?$row['moment_id']:0),
            'stage' => $data['stage']??(!empty($row)?$row['stage']:0),
            'event_time' => $data['event_time']??(!empty($row)?$row['event_time']:0),
            'add_score' => $data['add_score']??(!empty($row)?$row['add_score']:0),
            'add_self_score' => $data['add_self_score']??(!empty($row)?$row['add_self_score']:0),
            'shield_name' => $data['shield_name']??(!empty($row)?$row['shield_name']:''),
            'shield_icon' => $data['shield_icon']??(!empty($row)?$row['shield_icon']:''),
            'defense_name' => $data['defense_name']??(!empty($row)?$row['defense_name']:''),
            'defense_icon' => $data['defense_icon']??(!empty($row)?$row['defense_icon']:''),
            'success_desc' => $data['success_desc']??(!empty($row)?$row['success_desc']:''),
            'failed_desc' => $data['failed_desc']??(!empty($row)?$row['failed_desc']:''),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                $maxId = $this->getMaxId();
                if($maxId < $this->maxId){
                    $saveData['id'] = $this->maxId;
                }
                $id = $this->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增数据失败");
                }
            }

            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], 1);
                foreach ($detailData as $key => $value) {
                    $value['stage'] = $data['stage'];//跟主表走
                    M('Admin_MomentStageAction')->validData($value);
                    $value['moment_id'] = $data['moment_id'];
                    if($data['_action'] != 'edit'){
                        $value['id'] = 0;
                    }
                    M('Admin_MomentStageAction')->saveData($value);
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
        Static_ResetData::momentStage($id);
    }
}
