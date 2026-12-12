<?php include __DIR__ . "/../title.php";

$ci = &get_instance();
?>

<!DOCTYPE html>
<html lang="en">

<head>

	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="description" content="">
	<meta name="author" content="">
	<title><?= e($judul) ?></title>

	<!-- Custom styles for this template-->
	<link href="<?php echo asset_url(); ?>css/cetak.css" rel="stylesheet">

</head>

<body>

	<?php include($content . ".php"); ?>

</body>

</html>
