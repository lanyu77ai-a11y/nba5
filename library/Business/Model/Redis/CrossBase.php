<?php
class Model_Redis_CrossBase extends Model_Redis_Base {
    public function __construct() {
        parent::__construct();
        $this->redis = $this->solidRedis = $this->crossRedis;
    }
}