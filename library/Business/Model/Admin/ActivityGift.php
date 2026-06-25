<?php
/**
 * 礼包
 */
class Model_Admin_ActivityGift extends Dao_Static_ActivityGift {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityGift');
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
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0,'reward'=>$data['reward_detail_id']??0]);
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
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'activity_id'=> $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'buy_type' => $data['buy_type']??(!empty($row)?$row['buy_type']:0),
            'init_price' => $data['init_price']??(!empty($row)?$row['init_price']:0),
            'price'=> $data['price']??(!empty($row)?$row['price']:0),
            'limit_num' => $data['limit_num']??(!empty($row)?$row['limit_num']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'loop_type'=> $data['loop_type']??(!empty($row)?$row['loop_type']:0),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'quality' => $data['quality']??(!empty($row)?$row['quality']:0),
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
        Static_ResetData::activityGift($id);
    }
}
