<?php
$_FILESROOT = $_SERVER['DOCUMENT_ROOT'] . '/files';
// function loadFile($args)
// {
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];
    // $params = json_decode($args['params']);
    // $file = $params->{'file'};
    // $type = $params->{'type'};
    $file = $_GET['file'];
    $type = $_GET['type'];

    if (!file_exists($_FILESROOT . '/' . $type . '/' . $file)) { // File was not found
        header('Content-Type: application/json');
        $out['message'] = 'file not found';
        $out['path'] = $_FILESROOT . '/' . $type . '/' . $file;
        echo json_encode($out, JSON_PRETTY_PRINT);
        exit();
    }

    $FILE = $_FILESROOT . '/' . $type . '/' . $file;
    header('Content-Description: File Transfer');
    header("Content-Type: " . mime_content_type($FILE));
    header('Content-Disposition: inline; filename="' . basename($file) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    // header('Content-Length: ' . filesize($file)); // TODO revisit
    readfile($FILE);
    exit;
// }
