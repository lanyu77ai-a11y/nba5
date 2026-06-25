<?php
/**
 * 活动关卡额外奖励
 */
class Model_Admin_StageReward extends Dao_Static_ActivityStageRewardExtra {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityStageRewardExtra');
    }
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){
        $errorMeg = M('Admin_Validate')->validData([
            'reward'=>$data['reward_detail_id']??0,
            ]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data){
        $id = $data['id']??0;
        $row = $this->dao->findById($data['id']??0);
        $saveData = [
            'stage_id'=> $data['stage_id']??(!empty($row)?$row['stage_id']:0),
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'weight'=> $data['weight']??(!empty($row)?$row['weight']:0),
            'rare_weight'=> $data['rare_weight']??(!empty($row)?$row['rare_weight']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'intro' => $data['intro']??(!empty($row)?$row['intro']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->dao->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500, '修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->dao->insert($saveData);
            if(!$id){
                E(-500, '新增数据失败');
            }
        }
        return ['id'=>$id];
    }
}
