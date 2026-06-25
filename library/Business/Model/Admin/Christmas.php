<?php
/**
 * 圣诞大战
 */
class Model_Admin_Christmas extends Dao_Static_ActivityChristmas {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityChristmas');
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
            'reward'=>$data['host_reward_detail_id']??0,
            'reward@1'=>$data['guest_reward_detail_id']??0,
            'npc'=>$data['host_npc_id']??0,
            'npc@1'=>$data['guest_npc_id']??0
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
            'activity_id'=> $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'host_npc_id'=> $data['host_npc_id']??(!empty($row)?$row['host_npc_id']:0),
            'guest_npc_id'=> $data['guest_npc_id']??(!empty($row)?$row['guest_npc_id']:0),
            'host_reward_detail_id'=> $data['host_reward_detail_id']??(!empty($row)?$row['host_reward_detail_id']:0),
            'guest_reward_detail_id'=> $data['guest_reward_detail_id']??(!empty($row)?$row['guest_reward_detail_id']:0),
            'fight_start_time' => $data['fight_start_time']??(!empty($row)?$row['fight_start_time']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'host_image' => $data['host_image']??(!empty($row)?$row['host_image']:''),
            'guest_image' => $data['guest_image']??(!empty($row)?$row['guest_image']:''),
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
        Static_ResetData::christmas($id);
    }
}
