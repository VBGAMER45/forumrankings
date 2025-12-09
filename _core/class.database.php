<?php

interface SystemDatabase
{
	public static function escape_string($data);
	
	public function connect($server,$dbusername,$dbpassword);
	public function getConnection();
	public function setDatabase($dbname);
	public function query($query,$filename,$linenumber,$connection='');   
	public function fetch_assoc($result);
	public function affected_rows($connection);
	public function insert_id($connection);
	public function fetch_row($result);
	public function num_rows($result);
    public function num_fields($result);
	public function fetch_array($result);
	public function free_result($result);
    public function error($connection);
	
}


class SystemMySQLDatabase implements SystemDatabase
{
    private $host = "";
    private $username = "";
    private $password = "";
    private $database = "";
    private $dbconnection = "";

    public function __construct($server,$dbusername,$dbpassword)
    {
        $this->host = $server;
        $this->username = $dbusername;
        $this->password = $dbpassword;

        $this->dbconnection = mysqli_connect($this->host,$this->username,$this->password);

    }

    public function connect($server,$dbusername,$dbpassword)
    {
        $this->host = $server;
        $this->username = $dbusername;
        $this->password = $dbpassword;

        $this->dbconnection = mysqli_connect($this->host,$this->username,$this->password);


        return $this->dbconnection;
    }



    public function getConnection()
    {
        return  $this->dbconnection;
    }



    public function setDatabase($dbname)
    {

        $this->database = $dbname;

        $result = mysqli_select_db($this->dbconnection,$dbname);

        if (!$result)
        {
            // throw new Exception("Unable to select $dbname");
            return false;
        }


        return true;
    }

    public function query($query,$filename,$linenumber,$connection='')
    {
        static $errorTryCount = 0;

        if (empty($connection))
            $connection = $this->dbconnection;

        if (empty($connection))
        {
            throw new Exception("A valid DB connection is required");
        }



        // Check for security issues

        if (defined("DEBUGQUERY"))
        {
            echo "Query: " . $query . '  <br />File: ' . $filename  . ' Line:' . $linenumber . '<br>';
            $time_start = microtime(true);
        }

        $query = trim($query);

        // Run Query
        $result = mysqli_query($connection,$query);
        $fail = true;
        // Check for errors
        if (mysqli_errno($connection))
        {


            if ($this->error($connection) == 'Lost connection to MySQL server during query' && $errorTryCount <3)
            {
                $fail = false;
                $errorTryCount++;

                $result = mysqli_query($connection,$query);


            }

            if (defined('NODBERROR_FATAL'))
            {
                $fail = false;
            }

            if ($fail == true)
            {

                if (substr_count($this->error($connection), "Can't find file: 'abtest") == 0)
                    SendEmail("vbgamer45@gmail.com","Database Error: Line:" . $linenumber,$query . " " . $this->error($connection). ' ' . $filename . ' ' . $linenumber . "\n IP: " . $_SERVER['REMOTE_ADDR']);

                fatal_error($query . " " . $this->error($connection) . ' ' . $filename . ' ' . $linenumber,true);
            }

        }
        else
        {
            $errorTryCount = 0;
        }

        if (defined("DEBUGQUERY"))
        {
            $time_end = microtime(true);
            $time = $time_end - $time_start;
            echo ' Time Taken: ' . $time . '<br>';
        }


        return $result;

    }


    public function raw_query($query,$connection)
    {
        if (empty($connection))
            $connection = $this->dbconnection;

        if (empty($connection))
        {
            throw new Exception("A valid DB connection is required");
        }




        return mysqli_query($connection,$query);
    }

    public function fetch_assoc($result)
    {

        return mysqli_fetch_assoc($result);
    }

    public function affected_rows($connection)
    {
        if (empty($connection))
            $connection = $this->dbconnection;

        return mysqli_affected_rows($connection);
    }

    public function insert_id($connection)
    {
        if (empty($connection))
            $connection = $this->dbconnection;

        return mysqli_insert_id($connection);
    }

    public function fetch_row($result)
    {

        return mysqli_fetch_row($result);
    }

    public function num_rows($result)
    {

        return mysqli_num_rows($result);
    }

    public function numrows($result)
    {


        return mysqli_num_rows($result);
    }

    public function fetch_array($result)
    {

        return mysqli_fetch_array($result);
    }

    public function free_result($result)
    {

        mysqli_free_result($result);
    }

    public static function escape_string($data)
    {
        return addslashes($data);
    }

    public function num_fields($result)
    {
        return mysqli_num_fields($result);
    }

    public function error($connection)
    {
        return mysqli_error($connection);
    }

	public function close($connection)
    {
        return mysqli_close($connection);
    }

    public function fetch_field($result,$offset)
    {
        mysqli_field_seek($result,$offset);

        return mysqli_fetch_field($result);
    }


}

?>