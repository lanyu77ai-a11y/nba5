<?php

/**
 * 范特西房间
 */
class Model_Admin_RoomTeamIndex extends Dao_Static_Cross_FantasyRoomTeamIndex {

    private  $state = 1;
    protected $numType = [
        1=>5,
        2=>8
    ];

    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyRoomTeamIndex');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){

    }
    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data){
        $matchIds = [];
        for($i=1; $i<=20; $i++){
            if(isset($data['match_id_'.$i])){
                $matchIds[] = $data['match_id_'.$i];
            }
        }
        $value = $this->numType[$data['num_type']];
        asort($matchIds);
        $value .=  "|" . implode("|", array_filter($matchIds));
        $row = $this->dao->find('value=?', $value);
        if(!empty($row)){//编辑或者同步存在数据
            $id = $row['id'];
        }else{
            $id = $this->insert(['value'=>$value, 'create_time'=>time()]);
        }
        return ['id'=>$id];
    }

}
