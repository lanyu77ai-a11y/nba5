<?php
/**
 * 奖励
 */
class Model_Admin_FantasyReward extends Dao_Static_Cross_FantasyReward {
    private $maxId = 1000001;
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyReward');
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

        for ($i=1; $i<=20; $i++){
            $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id_'.$i]??0]);
            if(!empty($errorMeg)){
                E(-500,$errorMeg);
            }
        }
        $errorMeg = M('Admin_Validate')->validData(['reward_range'=>$data['reward_range_id']??0]);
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
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'style'=> $data['style']??(!empty($row)?$row['style']:0),
            'worth'=> $data['worth']??(!empty($row)?$row['worth']:0),
            'reward_range_id'=> $data['reward_range_id']??(!empty($row)?$row['reward_range_id']:0),
            'reward_detail_id_1'=> $data['reward_detail_id_1']??(!empty($row)?$row['reward_detail_id_1']:0),
            'reward_detail_id_2' => $data['reward_detail_id_2']??(!empty($row)?$row['reward_detail_id_2']:0),
            'reward_detail_id_3' => $data['reward_detail_id_3']??(!empty($row)?$row['reward_detail_id_3']:0),
            'reward_detail_id_4'=> $data['reward_detail_id_4']??(!empty($row)?$row['reward_detail_id_4']:0),
            'reward_detail_id_5'=> $data['reward_detail_id_5']??(!empty($row)?$row['reward_detail_id_5']:0),
            'reward_detail_id_6' => $data['reward_detail_id_6']??(!empty($row)?$row['reward_detail_id_6']:0),
            'reward_detail_id_7' => $data['reward_detail_id_7']??(!empty($row)?$row['reward_detail_id_7']:0),
            'reward_detail_id_8'=> $data['reward_detail_id_8']??(!empty($row)?$row['reward_detail_id_8']:0),
            'reward_detail_id_9'=> $data['reward_detail_id_9']??(!empty($row)?$row['reward_detail_id_9']:0),
            'reward_detail_id_10' => $data['reward_detail_id_10']??(!empty($row)?$row['reward_detail_id_10']:0),
            'reward_detail_id_11' => $data['reward_detail_id_11']??(!empty($row)?$row['reward_detail_id_11']:0),
            'reward_detail_id_12'=> $data['reward_detail_id_12']??(!empty($row)?$row['reward_detail_id_12']:0),
            'reward_detail_id_13'=> $data['reward_detail_id_13']??(!empty($row)?$row['reward_detail_id_13']:0),
            'reward_detail_id_14' => $data['reward_detail_id_14']??(!empty($row)?$row['reward_detail_id_14']:0),
            'reward_detail_id_15' => $data['reward_detail_id_15']??(!empty($row)?$row['reward_detail_id_15']:0),
            'reward_detail_id_16'=> $data['reward_detail_id_16']??(!empty($row)?$row['reward_detail_id_16']:0),
            'reward_detail_id_17'=> $data['reward_detail_id_17']??(!empty($row)?$row['reward_detail_id_17']:0),
            'reward_detail_id_18' => $data['reward_detail_id_18']??(!empty($row)?$row['reward_detail_id_18']:0),
            'reward_detail_id_19' => $data['reward_detail_id_19']??(!empty($row)?$row['reward_detail_id_19']:0),
            'reward_detail_id_20'=> $data['reward_detail_id_20']??(!empty($row)?$row['reward_detail_id_20']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $saveData['update_time'] = time();
            $bol = $this->dao->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500, '修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }else{
                $maxId = $this->dao->getMaxId();
                if($maxId < $this->maxId){
                    $saveData['id'] = $this->maxId;
                }
            }
            $saveData['create_time'] = time();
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
        Static_ResetData::fantasyreward($id);
    }
}
