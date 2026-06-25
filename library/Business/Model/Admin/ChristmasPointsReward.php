<?php
/**
 * 圣诞大战积分奖励
 */
class Model_Admin_ChristmasPointsReward extends Dao_Static_ActivityChristmasPointsReward {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityChristmasPointsReward');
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
            'reward'=>$data['reward_detail_id']??0,
            'npc'=>$data['npc_id']??0
            ]);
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
            'npc_id'=> $data['npc_id']??(!empty($row)?$row['npc_id']:0),
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'period'=> $data['period']??(!empty($row)?$row['period']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'num' => $data['num']??(!empty($row)?$row['num']:0),
            'extra_num' => $data['extra_num']??(!empty($row)?$row['extra_num']:0),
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

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::christmaspointsreward($id);
    }
}
