<?php

//To Handle Session Variables on This Page
session_start();

if (empty($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

//Including Database Connection From db.php file to avoid rewriting in all files
require_once("db.php");

//If user Actually clicked apply button
if (isset($_GET['id'])) {

    $sql = "SELECT * FROM users WHERE id_user='$_SESSION[id_user]'";
    $result1 = $conn->query($sql);

    if ($result1->num_rows > 0) {
        $row1 = $result1->fetch_assoc();
        
        // Ensure numerical values before performing arithmetic operations
        $hsc = (float) $row1['hsc'];
        $ssc = (float) $row1['ssc'];
        $ug = (float) $row1['ug'];
        
        $sum = $hsc + $ssc + $ug;
        $total = ($sum / 3);
        //console.log(`Total Anil = ${total}`);

        $course1 = $row1['qualification'];
    }

    $sql = "SELECT maximumsalary, qualification FROM job_post WHERE id_jobpost='$_GET[id]'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        $eligibility = (float) $row['maximumsalary'];
         //console.log(`Total Anil = ${eligibility}`);

        $course2 = $row['qualification'];
        //console.log(`Total Anil = ${course2}`);




        if ($total >= $eligibility) {
            if ($course1 == $course2) {
                $_SESSION['status'] = "You are eligible for this drive.";
                $_SESSION['status_code'] = "success";
            }
        }
    }

    // for checking the eligibility & course criteria $total = $eligibility  course1 != $course2

    if ($total >= $eligibility ) {
        if ($course1 == $course2) {
            // check for status 
            $sql1 = "SELECT * FROM apply_job_post WHERE id_user='$_SESSION[id_user]' AND id_jobpost='$_GET[id]'";
            $result1 = $conn->query($sql1);
            
            if ($result1->num_rows == 0) {
                $sql4 = "SELECT C.id_company FROM job_post AS SJ INNER JOIN company AS C ON SJ.id_company=C.id_company WHERE id_jobpost = '$_GET[id]'";
                $result4 = $conn->query($sql4);
                $row4 = $result4->fetch_assoc();
                $id_company = $row4['id_company'];

                $sql = "INSERT INTO apply_job_post(id_jobpost, id_company, id_user) VALUES ('$_GET[id]', '$id_company', '$_SESSION[id_user]')";

                if ($conn->query($sql) === TRUE) {
                    $_SESSION['jobApplySuccess'] = true;
                    header("Location: user/index.php");
                    $_SESSION['status1'] = "Congrats!";
                    $_SESSION['status_code1'] = "success";
                    exit();
                } else {
                    echo "Error " . $sql . "<br>" . $conn->error;
                }

                $conn->close();
            } else {
                header("Location: view-job-post.php?id=" . $_GET['id']);
                $_SESSION['status'] = "You have already applied for this Drive.";
                $_SESSION['status_code'] = "success";
                exit();
            }
        } else {
            header("Location: view-job-post.php?id=" . $_GET['id']);
            $_SESSION['status'] = "You are not eligible for this drive due to the course criteria.";
            $_SESSION['status_code'] = "success";
        }
    } else {
        header("Location: view-job-post.php?id=" . $_GET['id']);
        $_SESSION['status'] = "You are not eligible for this drive due to the overall percentage criteria. Update your marks in your profile, if you think you are eligible.";
        $_SESSION['status_code'] = "success";
    }
} else {
    header("Location: user/index.php");
}
