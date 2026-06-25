<?php

/**
 * @Notes:兑换码
 * @Interface Model_Admin_RedeemCode
 * @author: Lvzhaoxing
 * @Time: 2023/7/7   10:53
 */
class Model_Admin_RedeemCode extends Dao_Static_RedeemCode {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_RedeemCOde');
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
                if(!empty($row)){
                    E(-500,'当前ID已被占用：'.$data['id']);
                }
                /*$codeRow = $this->dao->find('channel=? and batch=?', [$data['channel'], $data['batch']]);
                if(!empty($codeRow)){
                    E(-500,'当前批次号已存在：'.$data['batch']);
                }*/
                break;
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
        }
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            throw new Exception($errorMeg);
        }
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
            'id'=> empty($id)?$data['id']: $id,
            'channel'=> $data['channel']??(!empty($row)?$row['channel']:''),
            'server_id'=>$data['server_id']??(!empty($row)?$row['server_id']:0),
            'batch' => $data['batch']??(!empty($row)?$row['batch']:''),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'expire_time'=> $data['expire_time']??(!empty($row)?$row['expire_time']:0),
            //'redeem_content' => $data['redeem_content']??(!empty($row)?$row['redeem_content']:''),
            //'third_redeem_content' => $data['third_redeem_content']??(!empty($row)?$row['third_redeem_content']:''),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'single_repeat_times' => $data['single_repeat_times']??(!empty($row)?$row['single_repeat_times']:0),
            'redeem_times' => $data['redeem_times']??(!empty($row)?$row['redeem_times']:0),
            'for_guest' => $data['for_guest']??(!empty($row)?$row['for_guest']:0),
            'platform' => $data['platform']??(!empty($row)?$row['platform']:''),
            'conditions' => $data['conditions']??(!empty($row)?$row['conditions']:''),
        ];
        $ids = [];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                if(isset($data['update_batch']) && !empty($data['update_batch'])){//批次修改
                    unset($saveData['id']);
                    $bol = $this->dao->update($saveData, "batch=? and channel=?", [$saveData['batch'], $saveData['channel']]);
                }else{
                    $bol = $this->dao->update($saveData, "id=?", [$id]);
                }
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $saveData['create_time'] = tt_time();
                if($data['nums'] > 0){
                    $tryCount = 10;
                    $flag = false;
                    for ($i=$data['nums']; $i>0; $i--){
                        while ($tryCount > 0) {
                            $saveData["redeem_content"] = $saveData["channel"] . $saveData["batch"] . tt_random_string();
                            $codeRow = $this->dao->find('redeem_content=?', $saveData['redeem_content']);
                            if (!empty($codeRow)) {
                                --$tryCount;
                            }
                            else {
                                $flag = true;
                                break;
                            }
                        }
                        if($flag){
                            $id = $this->dao->insert($saveData);
                            if(!$id){
                                throw new Exception("新增数据失败");
                            }
                            $ids[] = $id;
                        }else{
                            throw new Exception("兑换码已存在:".$saveData['redeem_content']);
                        }
                    }
                }else{
                    throw new Exception("发放数量必选大于0");
                }
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        if(empty($ids)){
            $ids = [$id];
        }
        if(count($ids) > 1){//只有修改才会修改缓存
            $ids = [count($ids)];
        }
        return ['id'=>$ids];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($ids){
        if(!is_array($ids)){
            $ids = [$ids];
        }
        if(count($ids) ==1){
            Static_ResetData::redeemcode($ids);
        }
    }
}
