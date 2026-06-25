<?php
/**
 * 奖励
 */
class Model_Admin_Reward extends Dao_Static_RewardDetail {
    private $maxId = 1000001;
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_RewardDetail');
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
        $bol = false;
        for ($i=1; $i<=5; $i++){
            //道具
            if($data['award_type_'.$i] == Constant_Param::AWARD_TYPE_ITEM){
                $errorMeg = M('Admin_Validate')->validData(['item'=>$data['award_id_'.$i]??0]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
            }else if($data['award_type_'.$i] == Constant_Param::AWARD_TYPE_CARD){
                $errorMeg = M('Admin_Validate')->validData(['card'=>$data['award_id_'.$i]??0]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
            }
            if(!empty($data['award_type_'.$i])){
                $bol = true;
                break;
            }
        }
        if(!$bol){
            E(-500,'至少填写一个奖励');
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
            'award_type_1'=> $data['award_type_1']??(!empty($row)?$row['award_type_1']:0),
            'award_id_1' => $data['award_id_1']??(!empty($row)?$row['award_id_1']:0),
            'award_num_1' => $data['award_num_1']??(!empty($row)?$row['award_num_1']:0),
            'award_type_2'=> $data['award_type_2']??(!empty($row)?$row['award_type_2']:0),
            'award_id_2' => $data['award_id_2']??(!empty($row)?$row['award_id_2']:0),
            'award_num_2' => $data['award_num_2']??(!empty($row)?$row['award_num_2']:0),
            'award_type_3'=> $data['award_type_3']??(!empty($row)?$row['award_type_3']:0),
            'award_id_3' => $data['award_id_3']??(!empty($row)?$row['award_id_3']:0),
            'award_num_3' => $data['award_num_3']??(!empty($row)?$row['award_num_3']:0),
            'award_type_4'=> $data['award_type_4']??(!empty($row)?$row['award_type_4']:0),
            'award_id_4' => $data['award_id_4']??(!empty($row)?$row['award_id_4']:0),
            'award_num_4' => $data['award_num_4']??(!empty($row)?$row['award_num_4']:0),
            'award_type_5'=> $data['award_type_5']??(!empty($row)?$row['award_type_5']:0),
            'award_id_5' => $data['award_id_5']??(!empty($row)?$row['award_id_5']:0),
            'award_num_5' => $data['award_num_5']??(!empty($row)?$row['award_num_5']:0),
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
        Static_ResetData::reward($id);
    }
}
