<?php

/**
 * @Notes:战斗事件
 * @Interface Model_Admin_Fight
 * @author: Lvzhaoxing
 * @Time: 2023/9/11   20:03
 */
class Model_Admin_Fight extends Dao_Static_Item {

    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_FightEvent');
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

    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @param    [type]       $row  [空则是推送新增]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'id' => $id,
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'state'=> $data['state']??(!empty($row)?$row['state']:0),
            'uptime'=>tt_time(),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->dao->update($saveData, "id=?", [$row['id']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            $id = $this->dao->insert($saveData);
            if(!$id){
                throw new Exception("新增数据失败");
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
        $row = $this->dao->findById($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['fight_event' => [$id => $row]]);
    }
}
