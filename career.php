<?php
require_once __DIR__ . '/form_mailer.php';

$profiles = ['Web Developer', 'Web Designer', 'Soft. Developer', 'Android Developer', 'Tester', 'Marketing', 'HR'];
$skillOptions = ['HTML', 'CSS', 'Java Script', 'PHP', 'JAVA', '.NET', 'Other'];

$errors = [];
$sendError = '';
$old = ['r_name' => '', 'r_email' => '', 'r_profile' => '', 'r_mobile' => '', 'r_radio' => 'Fresher', 'r_year' => '', 'r_month' => '', 'r_skills' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A file bigger than post_max_size empties $_POST entirely.
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $errors[] = 'The uploaded file is too large. Maximum size is ' . (form_config()['resume_max_bytes'] / 1048576) . ' MB.';
    } else {
        foreach (['r_name', 'r_email', 'r_profile', 'r_mobile', 'r_radio', 'r_year', 'r_month'] as $key) {
            $old[$key] = form_input($key);
        }
        $old['r_skills'] = isset($_POST['r_skills']) && is_array($_POST['r_skills'])
            ? array_values(array_intersect($skillOptions, $_POST['r_skills'])) : [];

        if (form_is_spam()) {
            header('Location: career.php?status=success#career-form');
            exit;
        }
        if (!form_token_valid()) {
            $errors[] = 'Your session expired. Please submit the form again.';
        }
        if ($old['r_name'] === '' || mb_strlen($old['r_name']) > 100) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($old['r_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!in_array($old['r_profile'], $profiles, true)) {
            $errors[] = 'Please select your profile.';
        }
        if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $old['r_mobile'])) {
            $errors[] = 'Please enter a valid mobile number.';
        }
        if (!in_array($old['r_radio'], ['Fresher', 'Experienced'], true)) {
            $old['r_radio'] = 'Fresher';
        }
        if ($old['r_radio'] === 'Experienced') {
            $y = filter_var($old['r_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 50]]);
            $m = filter_var($old['r_month'] === '' ? '0' : $old['r_month'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 11]]);
            if ($y === false || $m === false || ($y === 0 && $m === 0)) {
                $errors[] = 'Please enter your experience (years 0-50, months 0-11).';
            }
        }
        if ($old['r_profile'] !== 'HR' && !$old['r_skills']) {
            $errors[] = 'Please select at least one language.';
        }

        // Resume upload: attached to the email, never stored on the server.
        $attachment = null;
        $file = $_FILES['r_resume'] ?? null;
        $cfg = form_config();
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Please upload your resume.';
        } elseif (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $cfg['resume_max_bytes']) {
            $errors[] = 'Resume is too large. Maximum size is ' . ($cfg['resume_max_bytes'] / 1048576) . ' MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Resume upload failed. Please try again.';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $cfg['resume_extensions'], true)) {
                $errors[] = 'Resume must be a ' . strtoupper(implode(', ', $cfg['resume_extensions'])) . ' file.';
            } else {
                $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $old['r_name']) ?: 'candidate';
                $attachment = ['path' => $file['tmp_name'], 'name' => 'Resume_' . trim($safeName, '_') . '.' . $ext];
            }
        }

        if (!$errors) {
            $experience = $old['r_radio'] === 'Experienced'
                ? sprintf('%d year(s) %d month(s)', (int) $old['r_year'], (int) $old['r_month'])
                : 'Fresher';
            $html = form_email_html('New job application', [
                'Name'       => $old['r_name'],
                'Email'      => $old['r_email'],
                'Profile'    => $old['r_profile'],
                'Mobile'     => $old['r_mobile'],
                'Experience' => $experience,
                'Languages'  => $old['r_skills'] ? implode(', ', $old['r_skills']) : '-',
                'Resume'     => $attachment['name'] . ' (attached)',
            ]);
            list($ok, $err) = form_send_mail(
                'Job application: ' . $old['r_profile'] . ' - ' . $old['r_name'],
                $html, $old['r_email'], $old['r_name'], [$attachment]
            );
            if ($ok) {
                header('Location: career.php?status=success#career-form');
                exit;
            }
            $sendError = form_failure_message($err);
        }
    }
}
$token = form_token();
$sent = isset($_GET['status']) && $_GET['status'] === 'success';
$isExperienced = $old['r_radio'] === 'Experienced';
?>
<!DOCTYPE HTML>
<html>
	<head>
   <meta charset="utf-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <title>Cresol.in</title>
   <meta name="viewport" content="width=device-width, initial-scale=1">
   <meta property="og:title" content=""/>
   <meta property="og:image" content=""/>
   <meta property="og:url" content=""/>
   <meta property="og:site_name" content=""/>
   <meta property="og:description" content=""/>
   <meta name="twitter:title" content="" />
   <meta name="twitter:image" content="" />
   <meta name="twitter:url" content="" />
   <meta name="twitter:card" content="" />
   <link href="https://fonts.googleapis.com/css?family=Work+Sans:300,400,500,700,800" rel="stylesheet">
   
   
   <link rel="stylesheet" href="css/bootstrap.css">
   
   <link rel="stylesheet" href="css/hover_effect.css">
   
    <link rel="stylesheet" href="css/aos_style.css">
    <link rel="stylesheet" href="css/aos.css">
   <!-- <link rel="stylesheet" href="css/style.css"> -->
   <link rel="stylesheet" href="css/style.css?version=1">
   <link rel="stylesheet" type="text/css" href="css/ico_style.css">
   
   <link rel="stylesheet" type="text/css" href="hover_master/css/hover.css">
   <link rel="stylesheet" type="text/css" href="hover_master/css/hover-min.css">
   <link rel="stylesheet" href="fontawesome-free-5.0.13/web-fonts-with-css/css/fontawesome-all.css">
    <link rel="stylesheet" href="fontawesome-free-5.0.13/web-fonts-with-css/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="fontawesome-free-5.0.13/web-fonts-with-css/css/fontawesome.css">
    <link rel="stylesheet" href="fontawesome-free-5.0.13/web-fonts-with-css/css/fontawesome.min.css">
    <link rel="stylesheet" href="fontawesome-free-5.0.13/web-fonts-with-css/css/font-awesome-animation.css">
    <link rel="stylesheet" href="fontawesome-free-5.0.13/web-fonts-with-css/css/font-awesome-animation.min.css">
    <link rel="stylesheet" type="text/css" href="css/select2.css">
    <link rel="stylesheet" type="text/css" href="css/select2.min.css">

    

   </head>
	<body>

	

	<a class="quick-chat" style="display: none;">
		<i class="fa fa-comments-o faa-tada animated fa-2x"></i>

	</a>
		

	<div class="fh5co-loader"></div>
	
	<div id="page">
	<div id="header"></div>



<div >
    
  
</div>


	<header id="fh5co-header"    role="banner" style="background-image:url(images/header_bg_service.jpg); padding-bottom: 2em; padding-top: 3em; margin-top: 7em;" data-stellar-background-ratio="0.5">
		<div class="overlay"></div>

       <div class="container">
      <h2>Career</h2>

      <p>we have worked to produce sites and elements for the web, Mobile, Desktop  that are not only at the height <br>of current design and functionality, but also reach the needs imagined by our clients.</p>
   </div>
	
	</header>


	<div class="pagination-gray"> 
       Homepage&nbsp;&nbsp;<i class="fa fa-angle-right"></i>&nbsp;&nbsp;<span class="active">Services</span>
   </div>


  <div class="container"> 
<div class="career-section">
  
    <div class="row">
      <div class="col-md-6">
        <div class="career-inner">
         
        
          <h4>Fill your information here.</h4>
         
         <hr>
        </div>

        <div id="career-form">
        <?php if ($sent): ?>
          <div class="alert alert-success">Thank you for applying! We have received your application and will contact you if your profile matches.</div>
        <?php endif; ?>
        <?php if ($errors): ?>
          <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
        <?php endif; ?>
        <?php if ($sendError !== ''): ?>
          <div class="alert alert-danger"><?php echo e($sendError); ?></div>
        <?php endif; ?>
        </div>

        <form action="career.php#career-form" method="POST" enctype="multipart/form-data">
         <input type="hidden" name="form_token" value="<?php echo e($token); ?>">
         <div style="position:absolute;left:-9999px" aria-hidden="true">
           <input type="text" name="website" tabindex="-1" autocomplete="off">
         </div>
         <div class="career-form">
        <div class="row">
         
           <div class='col-md-6'>
             <label>Your Name</label>
             <input id="name" type="text" name="r_name" class="form-control" required maxlength="100" placeholder="Your full name" value="<?php echo e($old['r_name']); ?>">
           </div>
           <div class='col-md-6'>
             <label>Your Profile </label>
             <select class="form-control" id="profile" name='r_profile' required>
               <option value="">Select</option>
               <?php foreach ($profiles as $p): ?>
               <option value="<?php echo e($p); ?>"<?php echo $old['r_profile'] === $p ? ' selected' : ''; ?>><?php echo e($p); ?></option>
               <?php endforeach; ?>
             </select>
           </div>

           <div class='col-md-6'>
             <label>Email</label>
             <input id="email" type="email" name="r_email" class="form-control" required maxlength="150" placeholder="Your email address" value="<?php echo e($old['r_email']); ?>">
           </div>

              <div class="col-md-6">
             <label>Mobile Number</label>
             <input id="mobile" type="tel" name="r_mobile" class="form-control" required maxlength="20" pattern="\+?[0-9 ()\-]{7,20}" placeholder="Enter Mobile Number" value="<?php echo e($old['r_mobile']); ?>">
           </div>


              <div class="col-md-12 radio-margin">
            <div class="row">

               <div class="col-md-5">
                   <label class="container-radio" >Fresher
             <input type="radio"  name="r_radio" id="radio-1" value="Fresher"<?php echo $isExperienced ? '' : ' checked'; ?>>
             <span class="checkmark"></span>
                   </label>
                </div>

            <div class="col-md-6">
              <label class="container-radio">Experienced
             <input type="radio"  name="r_radio" id="radio-2" value="Experienced"<?php echo $isExperienced ? ' checked' : ''; ?>>
             <span class="checkmark"></span>
              </label>
            </div>

                </div>
           </div>

                <div class="experience-section"<?php echo $isExperienced ? '' : ' style="display: none;"'; ?>>
             <div class="col-md-6">
                 <label>Years</label>
                  <input id="years"  type="number" name="r_year" class="form-control" min="0" max="50" placeholder="- -" value="<?php echo e($old['r_year']); ?>">
               </div>
                <div class="col-md-6">
                 <label>Month</label>
                 <input id="months" type="number" name="r_month" class="form-control" min="0" max="11" placeholder="- -" value="<?php echo e($old['r_month']); ?>">
               </div>
             </div>

               <div class="col-md-12" id="select-language"<?php echo $old['r_profile'] === 'HR' ? ' style="display: none;"' : ''; ?>>
            <label>Select Languages</label>  
  <select class="js-example-basic-multiple form-control" name="r_skills[]" multiple="multiple" id="select_language">
  <?php foreach ($skillOptions as $sk): ?>
  <option value="<?php echo e($sk); ?>"<?php echo in_array($sk, $old['r_skills'], true) ? ' selected' : ''; ?>><?php echo e($sk); ?></option>
  <?php endforeach; ?>
</select>
             </div>

        </div>
        <hr>
        <div class="form-footer">
       <div class="row">
          <div class="col-md-6">

                <div >
                    <label>Upload Resume (PDF, DOC, DOCX &ndash; max 5 MB)</label>
                   <input type="file"  style="width:100%" id="resume_file" name='r_resume' required accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                </div>
               
              </div>
              <div class="col-md-6">
                <input type="submit" value="Submit" class="btn btn-primary" style="width:100%" >
              </div>
       </div>
       </div>
        </div>

        </form>


      </div>
      <div class="col-md-6 ">
       <img src="images/career_img2.jpg">
      </div>
      
    </div>
    </div>
</div>
	
   

<div id="footer"></div>
	</div>

   <div class="copyright-part">&copy; 2018-2019 Cresol.in All rights Reserved, Designed by cresol.in</div>

	<div class="gototop js-top" style="display: none">
		<a href="#" class="js-gotop"><i class="icon-arrow-up"></i></a>
	</div>
	
	<!-- jQuery -->
	  <script src="js/jquery.min.js"></script>
   <!-- jQuery Easing -->
   
   <!-- Bootstrap -->
   <script src="js/bootstrap.min.js"></script>
   <!-- Waypoints -->
   <script src="js/jquery.waypoints.min.js"></script>
   <!-- Stellar Parallax -->
   <script src="js/jquery.stellar.min.js"></script>
   <!-- Carousel -->
   <script src="js/owl.carousel.min.js"></script>
   <!-- countTo -->
   <script src="js/jquery.countTo.js"></script>
   <!-- Magnific Popup -->
   <script src="js/jquery.magnific-popup.min.js"></script>
   <script src="js/magnific-popup-options.js"></script>
   <!-- Main -->
   <script src="js/main.js"></script>
   
   <script src="js/aos.js"></script>
    <script src="js/aos_function.js"></script>

   <script>
      AOS.init({
        easing: 'ease-in-out-sine'
      });
    </script>
<script src="js/application_function.js"></script>

    <script type="text/javascript">
      function animate_string(id) 
{
    var element = document.getElementById(id);
    var textNode = element.childNodes[0]; // assuming no other children
    var text = textNode.data;

setInterval(function () 
{
 text = text[text.length - 1] + text.substring(0, text.length - 1);
  textNode.data = text;
}, 100);
}
    </script>


    


      <script type="text/javascript">
      
     $(window).scroll(function(){

       if ($(this).scrollTop()>100){
         $('.top').hide();
        
        $('.fh5co-nav-toggle').css('top','4px');

       }

       else{
         $('.top').show();
         $('.fh5co-nav-toggle').css('top','71px');
       }

     });

    </script>


        <script> 
$(document).ready(function(){
  
  $("#header").load("header.html"); 
  $("#footer").load("footer.html"); 
  });
</script> 


<script type="text/javascript">
    $(document).ready(function() {
    $('#radio-1').click(function() {
      
    $('.experience-section').hide()
    });


     $('#radio-2').click(function() {
      
    $('.experience-section').show()
    });


    });


</script>

<script type="text/javascript" src="js/select2.full.js"></script>
  <script type="text/javascript" src="js/select2.full.min.js"></script>
  <script type="text/javascript" src="js/select2.js"></script>
  <script type="text/javascript" src="js/select2.min.js"></script>


  <script type="text/javascript">
  $(document).ready(function() {
    $('.js-example-basic-multiple').select2({
       placeholder: "Select language"
       
    });

});

</script>

<script type="text/javascript">

  $('#profile').change(function(){

    var x=$('#profile').val();
    if(x=='HR'){
      $('#select-language').hide();
    }

    else{
          $('#select-language').show();
    }

  });



  

   
</script>




<!-- <script type="text/javascript">
   


  
$('#profile').change(function(){
  
   alert(profilevalue);
  if($(profilevalue=='0'){
    alert('asdasd');
  }
});


</script> -->
   

	</body>
</html>

