<?php
/**
 * 活动关卡
 */
class Model_Admin_Stage extends Dao_Static_ActivityStage {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityStage');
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
        $errorMeg = M('Admin_Validate')->validData([
            'activity'=>$data['activity_id']??0,
            'reward'=>$data['reward_detail_id']??0,
            'npc'=>$data['npc_id']??0,
            ]);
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
            foreach ($ids as $id){
                $row = $this->findById($id);
                $maxRow = $this->find('activity_id=? and state= ? and type=? and id > ?', [$row['activity_id'], 1, $row['type'],$id], 'min(id) as id');
                $tmpRow = ['id'=>$id, 'next_id'=>$maxRow['id']??0];//没有找到说明是最后一个设成0
                $this->saveData($tmpRow, $row);
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$ids];
    }

    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'activity_id'=> $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'title'=> $data['title']??(!empty($row)?$row['title']:0),
            'next_id'=> $data['next_id']??(!empty($row)?$row['next_id']:0),
            'npc_id'=> $data['npc_id']??(!empty($row)?$row['npc_id']:0),
            'npc_float_attr_num'=> $data['npc_float_attr_num']??(!empty($row)?$row['npc_float_attr_num']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'luck_extra_rare_num' => $data['luck_extra_rare_num']??(!empty($row)?$row['luck_extra_rare_num']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'stage_no' => $data['stage_no']??(!empty($row)?$row['stage_no']:0),
            'intro' => $data['intro']??(!empty($row)?$row['intro']:''),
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
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], 1);
                foreach ($detailData as $key => $value) {
                    M('Admin_StageReward')->validData($value);
                    $value['stage_id'] = $id;
                    M('Admin_StageReward')->saveData($value);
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
        Static_ResetData::stage($id);
    }
}
