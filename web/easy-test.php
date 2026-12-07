<?php
// Strict policy for the exam page itself (the terminal is served separately by ttyd).
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; frame-src 'self'; connect-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'none'; frame-ancestors 'none'");
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linux Test Center</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            height: 100vh;
            overflow: hidden;
        }
        .container { display: flex; height: 100%; }
        #shell-container {
            width: 65%;
            height: 100%;
            border-right: 1px solid #ccc;
            background: #000;
        }
        #exercises-container {
            width: 35%;
            height: 100%;
            overflow-y: auto;
            padding: 20px;
            position: relative;
        }
        #timer {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 10px;
            font-size: 16px;
            border-radius: 5px;
            color: white;
        }
        iframe { width: 100%; height: 100%; border: none; }
        .green { background-color: green; }
        .yellow { background-color: #c9a400; }
        .red { background-color: red; }
        .challenge-button {
            margin-top: 10px;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
        }
        .success { background-color: green; color: white; }
        .failure { background-color: red; color: white; }
        .checking { background-color: #666; color: white; }
        .reason { display: block; margin-top: 6px; font-size: 13px; color: #b00; min-height: 1em; }
        li { margin-bottom: 8px; }
        @media (max-width: 900px) {
            body { overflow: auto; height: auto; }
            .container { flex-direction: column; }
            #shell-container, #exercises-container { width: 100%; }
            #shell-container { height: 60vh; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Web terminal (ttyd), same origin over HTTPS -->
        <div id="shell-container">
            <iframe src="/terminal/" title="Linux terminal"></iframe>
        </div>

        <!-- Exercises -->
        <div id="exercises-container">
            <h1>Linux Exercises</h1>
            <div id="timer">30:00</div>
            <ul>
                <h4>Welcome to the Linux Testcenter Challenge: EASY 1</h4>
                You are logged in as <strong>candidate</strong>. Your files are in <strong>/challenge</strong>.
                <strong><h3>Needle in a haystack</h3></strong>

                <li><strong>Challenge 1:</strong> In this challenge, your task is to find the <strong>flag</strong> hidden in a file located under the directory <strong>/challenge</strong>. <br>
                    Once you locate it, redirect the stdout of this file to <strong>/challenge/flag1.txt</strong>.</li>
                <button id="challenge1Button" class="challenge-button" data-challenge="1">Verify Challenge 1</button>
                <span id="challenge1Reason" class="reason"></span><br>

                <li><strong>Challenge 2:</strong> Your objective is to locate a big file within the subdirs of <strong>/challenge</strong>. Once found, compress it using just <strong>one</strong> compression algorithm. <br>
                    The output file (compressed file) <strong>must be smaller than 30K</strong>. Once compressed, put it in <strong>/challenge/bigfile.txt.xx</strong>, xx being the compression algorithm's extension.</li>
                <button id="challenge2Button" class="challenge-button" data-challenge="2">Verify Challenge 2</button>
                <span id="challenge2Reason" class="reason"></span><br>

                <br><strong>Wishing you the best of luck on your Linux adventure!</strong>
            </ul>
        </div>
    </div>
    <script src="testcenter.js"></script>
</body>
</html>
