<?php
/**
 * 红包
 */
class Model_Admin_RedPacket extends Dao_Static_RedPacket {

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
            'rob_type' => $data['rob_type']??(!empty($row)?$row['rob_type']:0),
            'rob_start_time' => $data['rob_start_time']??(!empty($row)?$row['rob_start_time']:0),
            'amount' => $data['amount']??(!empty($row)?$row['amount']:0),
            'num' => $data['num']??(!empty($row)?$row['num']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            //E(500,"数据已存在，不支持修改");
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(500,"新增数据失败");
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
        Static_ResetData::redPacket($id);
    }
}
