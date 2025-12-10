<?php

/// Getting environment variables defined in setenv.sh. Here it's TG_DIR, the root directory for biorels.
$TG_DIR=getenv('TG_DIR');
if ($TG_DIR===false)die('TG_DIR not set in setenv.sh');/// TG_DIR is not set as environment variable
if (!is_dir($TG_DIR))die('Unable to find directory '.$TG_DIR);//// TG_DIR is not an existing directory
if (!is_file($TG_DIR.'/BACKEND/CONTAINER/env-file.txt'))die('No environment file found'."\n");
if (!is_file($TG_DIR.'/BACKEND/CONTAINER/biorels_container.sif'))echo ('Warning - No container file found'."\n");



echo "\n\n\n\nCreating CONTAINER shells\n";
 $files1 = scandir($TG_DIR.'/BACKEND/SCRIPT/SHELL/');
 if (!is_dir($TG_DIR.'/BACKEND/CONTAINER_SHELL') && !mkdir($TG_DIR.'/BACKEND/CONTAINER_SHELL')) die('Unable to create CONTAINER_SHELL directory');



$SING_COMMAND='biorels_exe ';



foreach ($files1 as $file)
{
	if ($file=='.'||$file=='..'||$file=='setenv.sh')continue;
	echo "\t=>".$file."\n";
	chmod($TG_DIR.'/BACKEND/SCRIPT/SHELL/'.$file,0755);
	$fpO=fopen($TG_DIR.'/BACKEND/CONTAINER_SHELL/'.$file,'w');
	$fp=fopen($TG_DIR.'/BACKEND/SCRIPT/SHELL/'.$file,'r');

	while(!feof($fp))
	{
		$line=stream_get_line($fp,1000,"\n");
		if ($line=='')continue;
		if (substr($line,0,1)=='#'|| strpos($line,'source')!==false)fputs($fpO,$line."\n");
		else 
		{
			$IS_JOB=false;
			//echo $line."\n";
			
			$path=$TG_DIR.substr($line,strpos($line,'/',strpos($line,' ')));
			if (strpos($path,' $1')!==false)
			{
				$IS_JOB=true;
				$path=trim(str_replace("//","/",$path));
				$pos=strrpos($path,'/');
				$pos2=strpos($path,' ',$pos);
				$params=substr($path,$pos2);
				$path=substr($path,0,$pos2);
				
			}
			if (!is_file($path))
			{
				echo "WARNING: For ".$file.": The path in the script does not exist\nPath: ".$path."\n";
			}
			fputs($fpO,$SING_COMMAND.$line."\n");
		}

	}
	fclose($fp);
	fclose($fpO);
	
}




echo "\n\n\n\nCreating CONTAINER shells\n";
 $files1 = scandir($TG_DIR.'/BACKEND/PRIVATE_SCRIPT/SHELL/');

$SING_COMMAND='biorels_exe ';


foreach ($files1 as $file)
{
	if ($file=='.'||$file=='..'||$file=='setenv.sh')continue;
	echo "\t=>".$file."\n";
	chmod($TG_DIR.'/BACKEND/PRIVATE_SCRIPT/SHELL/'.$file,0755);
	$fpO=fopen($TG_DIR.'/BACKEND/CONTAINER_SHELL/'.$file,'w');
	$fp=fopen($TG_DIR.'/BACKEND/PRIVATE_SCRIPT/SHELL/'.$file,'r');

	while(!feof($fp))
	{
		$line=stream_get_line($fp,1000,"\n");
		if ($line=='')continue;
		if (substr($line,0,1)=='#'|| strpos($line,'source')!==false)fputs($fpO,$line."\n");
		else 
		{
			$path=$TG_DIR.substr($line,strpos($line,'/'));
			if (!is_file($path))
			{
				echo "WARNING: For ".$file.": The path in the script does not exist\nPath: ".$path."\n";
			}
			fputs($fpO,$SING_COMMAND.$line."\n");
		}

	}
	fclose($fp);
	fclose($fpO);
	
}



echo "INSTALL COMPLETE\n";

/// Check if NEXTFLOW mode is configured and generate Nextflow workflow templates
$CONFIG_USER_PATH = $TG_DIR.'/BACKEND/SCRIPT/CONFIG/CONFIG_USER';
if (is_file($CONFIG_USER_PATH)) {
    $config_content = file_get_contents($CONFIG_USER_PATH);
    if (strpos($config_content, 'MONITOR_TYPE') !== false && strpos($config_content, 'NEXTFLOW') !== false) {
        echo "\n\n\n\nDetected NEXTFLOW mode configuration\n";
        echo "Generating Nextflow workflow templates...\n";
        
        $NF_DIR = $TG_DIR.'/BACKEND/NEXTFLOW';
        if (!is_dir($NF_DIR) && !mkdir($NF_DIR, 0755, true)) {
            echo "WARNING: Unable to create NEXTFLOW directory\n";
        } else {
            /// Generate base Nextflow configuration for AWS Batch
            $NF_CONFIG = $NF_DIR.'/nextflow.config';
            $CONFIG_CONTENT = "// BioRels Nextflow Configuration for AWS Batch\n";
            $CONFIG_CONTENT .= "// Modify these settings based on your AWS environment\n\n";
            $CONFIG_CONTENT .= "params {\n";
            $CONFIG_CONTENT .= "    tg_dir = System.getenv('TG_DIR') ?: '/path/to/biorels'\n";
            $CONFIG_CONTENT .= "}\n\n";
            $CONFIG_CONTENT .= "profiles {\n";
            $CONFIG_CONTENT .= "    awsbatch {\n";
            $CONFIG_CONTENT .= "        process.executor = 'awsbatch'\n";
            $CONFIG_CONTENT .= "        process.queue = System.getenv('AWS_BATCH_QUEUE') ?: 'biorels-queue'\n";
            $CONFIG_CONTENT .= "        aws.region = System.getenv('AWS_REGION') ?: 'us-east-1'\n";
            $CONFIG_CONTENT .= "        aws.batch.cliPath = '/usr/local/bin/aws'\n";
            $CONFIG_CONTENT .= "    }\n";
            $CONFIG_CONTENT .= "    local {\n";
            $CONFIG_CONTENT .= "        process.executor = 'local'\n";
            $CONFIG_CONTENT .= "    }\n";
            $CONFIG_CONTENT .= "}\n\n";
            $CONFIG_CONTENT .= "// Default to local execution\n";
            $CONFIG_CONTENT .= "// Use -profile awsbatch to run on AWS Batch\n";
            
            file_put_contents($NF_CONFIG, $CONFIG_CONTENT);
            echo "\t=> Generated nextflow.config\n";
            
            /// Generate a template workflow file
            $NF_TEMPLATE = $NF_DIR.'/biorels_template.nf';
            $TEMPLATE_CONTENT = "#!/usr/bin/env nextflow\n\n";
            $TEMPLATE_CONTENT .= "// BioRels Nextflow Workflow Template\n";
            $TEMPLATE_CONTENT .= "// This template is used as a base for dynamically generated workflows\n\n";
            $TEMPLATE_CONTENT .= "nextflow.enable.dsl=2\n\n";
            $TEMPLATE_CONTENT .= "params.job_script = ''\n";
            $TEMPLATE_CONTENT .= "params.work_dir = ''\n\n";
            $TEMPLATE_CONTENT .= "process biorels_job {\n";
            $TEMPLATE_CONTENT .= "    // Memory and CPU can be overridden per-job\n";
            $TEMPLATE_CONTENT .= "    // memory '4 GB'\n";
            $TEMPLATE_CONTENT .= "    // cpus 1\n\n";
            $TEMPLATE_CONTENT .= "    input:\n";
            $TEMPLATE_CONTENT .= "    path script\n\n";
            $TEMPLATE_CONTENT .= "    script:\n";
            $TEMPLATE_CONTENT .= "    \"\"\"\n";
            $TEMPLATE_CONTENT .= "    sh \${script}\n";
            $TEMPLATE_CONTENT .= "    \"\"\"\n";
            $TEMPLATE_CONTENT .= "}\n\n";
            $TEMPLATE_CONTENT .= "workflow {\n";
            $TEMPLATE_CONTENT .= "    job_ch = Channel.fromPath(params.job_script)\n";
            $TEMPLATE_CONTENT .= "    biorels_job(job_ch)\n";
            $TEMPLATE_CONTENT .= "}\n";
            
            file_put_contents($NF_TEMPLATE, $TEMPLATE_CONTENT);
            echo "\t=> Generated biorels_template.nf\n";
            
            echo "Nextflow templates generated in ".$NF_DIR."\n";
        }
    }
}

?>
