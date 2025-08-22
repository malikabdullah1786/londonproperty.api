
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
include('newsletter_html.php');

$lf_occurrences;
$mi_occurrences;
$fp_occurrences;

// $document = new DOMDocument();
// $fHtml = htmlentities($html, ENT_COMPAT, 'UTF-8', false);

// $document->loadHTML($fHtml);
// $element = $document->getElementById("lifestyleSubTitle");
// echo $element->textContent;


$document = new DOMDocument();
$fHtml = mb_encode_numericentity($html, array(0x80, 0xffff, 0, 0xffff), 'UTF-8');

$document->loadHTML($fHtml);



// print_r($document->saveHTML());

$feed = new DOMDocument();
$feed->load('https://londonproperty.co.uk/en/feed/');
$json = array();
$json['title'] = $feed->getElementsByTagName('channel')->item(0)->getElementsByTagName('title')->item(0)->firstChild->nodeValue;
$json['description'] = $feed->getElementsByTagName('channel')->item(0)->getElementsByTagName('description')->item(0)->firstChild->nodeValue;
$json['link'] = $feed->getElementsByTagName('channel')->item(0)->getElementsByTagName('link')->item(0)->firstChild->nodeValue;
$items = $feed->getElementsByTagName('channel')->item(0)->getElementsByTagName('item');
$json['item'] = array();
$i = 0;

$values = array();
foreach ($items as $key => $item) {
	$title = $item->getElementsByTagName('title')->item(0)->firstChild->nodeValue;
	$description = $item->getElementsByTagName('description')->item(0)->firstChild->nodeValue;
	$pubDate = $item->getElementsByTagName('pubDate')->item(0)->firstChild->nodeValue;
	$guid = $item->getElementsByTagName('guid')->item(0)->firstChild->nodeValue;
	$category = $item->getElementsByTagName('category')->item(0)->firstChild->nodeValue;
	$subCategory = $item->getElementsByTagName('category')->item(1)->firstChild->nodeValue;

	$date = strtotime($pubDate);
	$now = time();
	$datediff = $now - $date;

	$days = round($datediff / (60 * 60 * 24));

	if ($days > 14) {
		continue;
	}

	$doc = new DOMDocument();
	$doc->loadHTML('<?xml encoding="utf-8" ?>' . (string)$description);
	$imgSrc = $doc->getElementsByTagName('img')[0]->getAttribute('src');
	$pTags = $doc->getElementsByTagName('p');
	$textLengths = [];
	$textString = [];

	foreach ($pTags as $pTag) {
		$textLengths[] = strlen($pTag->textContent);
		$textString[strlen($pTag->textContent)] = $pTag->textContent;
	}
	$longestString = max($textLengths);
	$descriptionString = $textString[$longestString];

	$json['item'][$key]['title'] = $title;
	$json['item'][$key]['img'] = $imgSrc;
	$json['item'][$key]['description'] = $descriptionString;
	$json['item'][$key]['pubdate'] = $pubDate;
	$json['item'][$key]['guid'] = $guid;
	$json['item'][$key]['category'] = $category;
	$json['item'][$key]['subCategory'] = $subCategory;


	if ($category == "Lifestyle" && $lf_occurrences !== 1) {
		$lifestyle["title"] = $title;
		$lifestyle["description"] = $descriptionString;
		$lifestyle["link"] = $guid;
		$lifestyle["category"] = $category;
		$lifestyle["subCategory"] = $subCategory;
		$lifestyle["img"] = $imgSrc;
		$lf_occurrences = 1;
		insertContent($category, $lifestyle, $document);
	}

	if ($category == "Market Insights" && $mi_occurrences !== 1) {
		$market_insights["title"] = $title;
		$market_insights["description"] = $descriptionString;
		$market_insights["link"] = $guid;
		$market_insights["category"] = $category;
		$market_insights["subCategory"] = $subCategory;
		$market_insights["img"] = $imgSrc;
		$mi_occurrences = 1;
		insertContent($category, $market_insights, $document);
	}

	if ($category == "Featured Properties" && $fp_occurrences !== 1) {
		$featured_prop["title"] = $title;
		$featured_prop["description"] = $descriptionString;
		$featured_prop["link"] = $guid;
		$featured_prop["category"] = $category;
		$featured_prop["subCategory"] = $subCategory;
		$featured_prop["img"] = $imgSrc;
		$fp_occurrences = 1;
		insertContent($category, $featured_prop, $document);
	}
}


$feed2 = new DOMDocument();
$feed2->load('https://feeds.buzzsprout.com/1476448.rss');
$json2 = array();
$json2['title'] = $feed2->getElementsByTagName('channel')->item(0)->getElementsByTagName('title')->item(0)->firstChild->nodeValue;
$json2['description'] = $feed2->getElementsByTagName('channel')->item(0)->getElementsByTagName('description')->item(0)->firstChild->nodeValue;
$json2['link'] = $feed2->getElementsByTagName('channel')->item(0)->getElementsByTagName('link')->item(0)->firstChild->nodeValue;
$items2 = $feed2->getElementsByTagName('channel')->item(0)->getElementsByTagName('item');



$json2['item'] = array();
$x = 0;

$values = array();
foreach ($items2 as $key => $item) {

	$title = $item->getElementsByTagName('title')->item(0)->firstChild->nodeValue;
	$pubDate = $item->getElementsByTagName('pubDate')->item(0)->firstChild->nodeValue;
	$link = $item->getElementsByTagName('link')->item(0)->firstChild->nodeValue;
	if ($link == null) {
		$link = 'https://londonproperty.co.uk/en/podcasts/';
	}

	$json2['item'][$key]['title'] = $title;
	$json2['item'][$key]['pubdate'] = $pubDate;
	$json2['item'][$key]['link'] = $link;
	$podcast['title'] = $title;
	$podcast['link'] = $link;

	insertPodcast($x, $podcast, $document);
	if ($x == 4) {
		break;
	}

	$x++;
}

function insertContent($category, $array, $document)
{	
	
	if ($array['subCategory'] == 'Videos') {
		$CTA = 'Watch the video';
	} elseif ($array['subCategory'] == 'Podcasts') {
		$CTA = 'Listen to the podcast';
	} else {
		$CTA = 'Read the article';
	}
	if ($category == 'Lifestyle') {
		$document->getElementById("lifestyleSubTitle")->textContent = htmlspecialchars($array['title']);
		$document->getElementById("lifestyleTitle")->textContent = htmlspecialchars($array['title']);
		$document->getElementById("lifestyleDesc")->textContent = htmlspecialchars($array['description']);
		$document->getElementById("lifestyleImg")->setAttribute('src', $array['img']);
		$document->getElementById("lifestyleLink")->setAttribute('href', $array['link']);
		$document->getElementById("lifestyleLink")->textContent = $CTA;
		$document->getElementById("lifestyleDiv")->setAttribute('style', 'display:block;');
	} else if ($category == "Market Insights") {
		$document->getElementById("marketInsightsSubTitle")->textContent = htmlspecialchars($array['title']);
		$document->getElementById("marketInsightsTitle")->textContent = htmlspecialchars($array['title']);
		$document->getElementById("marketInsightsDesc")->textContent = htmlspecialchars($array['description']);
		$document->getElementById("marketInsightsImg")->setAttribute('src', $array['img']);
		$document->getElementById("marketInsightsLink")->setAttribute('href', $array['link']);
		$document->getElementById("marketInsightsLink")->textContent = $CTA;
		$document->getElementById("marketInsightsDiv")->setAttribute('style', 'display:block;');
	} else if ($category == "Featured Properties") {
		// $document->getElementById("featuredPropCTA")->textContent = $CTA;
		$document->getElementById("featuredPropSubTitle")->textContent = htmlspecialchars($array['title']);
		$document->getElementById("featuredPropTitle")->textContent = htmlspecialchars($array['title']);
		$document->getElementById("featuredPropDesc")->textContent = htmlspecialchars($array['description']);
		$document->getElementById("featuredPropImg")->setAttribute('src', $array['img']);
		$document->getElementById("featuredPropLink")->setAttribute('href', $array['link']);
		$document->getElementById("featuredPropLink")->textContent = $CTA;
		$document->getElementById("featuredPropDiv")->setAttribute('style', 'display:block;');
	}
}

function insertPodcast($i, $array, $doc)
{
	$str = substr($array['title'], 0, 50);
	if (strlen($array['title']) > 50) {
		$str = $str . '...';
	} else {
		$str = $array['title'];
	}

	$doc->getElementById("podDesc" . ($i + 1))->textContent = htmlspecialchars($str);
	$doc->getElementById("playButton" . ($i + 1))->setAttribute('href', $array['link']);
}

$finalHTML = ($document->saveHTML());
$finalHTML = htmlspecialchars_decode($finalHTML);

// $key = file_get_contents('secret/mailchimp_key');
$key = 'c70a35e31f7f81c3694f30e0d7e79941-us2';
$tempId = "11448404";
function updateMailchimpTemplate($apiKey, $templateId, $htmlContent)
{
	$url = 'https://us2.api.mailchimp.com/3.0/templates/' . $templateId;

	$data = array(
		'name' => 'Updated Template Name', // Replace with the desired template name
		'html' => $htmlContent,
	);

	$jsonData = json_encode($data);

	$headers = array(
		'Content-Type: application/json',
		'Authorization: apikey ' . $apiKey,
	);

	// Initialize cURL session
	$ch = curl_init($url);

	// Set cURL options
	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
	curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	// Execute cURL session
	$response = curl_exec($ch);

	// Check for cURL errors
	if (curl_errno($ch)) {
		// Handle the error appropriately
		echo 'cURL error: ' . curl_error($ch);
	}

	// Close cURL session
	curl_close($ch);

	// Return the API response
	return $response;
}
updateMailchimpTemplate($key, $tempId, $finalHTML);

?>