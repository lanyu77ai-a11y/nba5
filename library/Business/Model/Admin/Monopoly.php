<?php

/**
 * 强手棋
 */
class Model_Admin_Monopoly extends Dao_Static_ActivityMonopoly {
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
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0,'activity'=>$data['activity_id']??0]);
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
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'title_id' => $data['title_id']??(!empty($row)?$row['title_id']:''),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'lucky' => $data['lucky']??(!empty($row)?$row['lucky']:0),
            'pond' => $data['pond']??(!empty($row)?$row['pond']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $saveData['update_time'] = time();
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                $saveData['create_time'] = time();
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
                    M('Admin_MonopolyDetail')->validData($value);
                    $value['monopoly_id'] = $id;
                    $detailId = M('Admin_MonopolyDetail')->saveData($value);
                    if(!empty($value['level_list'])){
                        foreach ($value['level_list'] as $levelRow){
                            $levelRow['monopoly_detail_id'] = $detailId;
                            M('Admin_MonopolyDetailLevel')->saveData($levelRow);
                        }
                    }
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
        Static_ResetData::monopoly($id);
    }
}
