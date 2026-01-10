<?php
session_start();
include('db.php');

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$selectedUser = isset($_GET['user']) ? mysqli_real_escape_string($conn, $_GET['user']) : '';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Chat System</title>
    <link rel="stylesheet" href="style_text.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>

<body>

<div class="app">

    <!-- TOP BAR -->
    <div class="topbar">
        <div>Welcome,<span class="username"> <?php echo ucfirst($username); ?></span></div>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="layout">

        <!-- LEFT SIDEBAR -->
        <div class="sidebar">
            <div class="sidebar-header">Messages</div>

            <?php
          $sql = "
          SELECT 
              IF(sender = '$username', receiver, sender) AS chat_user,
              MAX(created_at) AS last_time,
              SUM(CASE WHEN receiver = '$username' AND is_read = 0 THEN 1 ELSE 0 END) AS unread_count
          FROM chat_messages
          WHERE sender = '$username' OR receiver = '$username'
          GROUP BY chat_user
          ORDER BY last_time DESC
          ";
          $res = mysqli_query($conn, $sql);
          
         
           $chattedUsers = [];
           
           while ($row = mysqli_fetch_assoc($res)) {
            $user = $row['chat_user'];
            $unread = $row['unread_count']; // number of unread messages
            $chattedUsers[] = $user;
            $active = ($user == $selectedUser) ? 'active' : '';
        
            echo "
            <a href='text.php?user=$user' class='contact $active'>
                <div class='avatar'>👤</div>
                <div class='contact-info'>
                    <div class='name'>".ucfirst($user)."</div>
                </div>
                " . ($unread > 0 ? "<div class='unread'>$unread</div>" : "") . "
            </a>";
        }
        
           
           // 2. Users with NO chat yet (shown below)
           $excludeUsers = "'" . implode("','", $chattedUsers) . "'";
           $excludeUsers = $excludeUsers ?: "''";
           
           $sql2 = "
           SELECT username FROM users 
           WHERE username != '$username'
           AND username NOT IN ($excludeUsers)
           ";
           
           $res2 = mysqli_query($conn, $sql2);
           
           while ($row = mysqli_fetch_assoc($res2)) {
               $user = $row['username'];
               $active = ($user == $selectedUser) ? 'active' : '';
           
               echo "
               <a href='text.php?user=$user' class='contact $active'>
                   <div class='avatar'>👤</div>
                   <div class='contact-info'>
                       <div class='name'>".ucfirst($user)."</div>
                   </div>
               </a>";
           }
           
        
            ?>
        </div>

        <!-- RIGHT CHAT AREA -->
        <div class="chat">
            <?php if ($selectedUser): ?>

            <div class="chat-header">
                <span><?php echo ucfirst($selectedUser); ?></span>
            </div>

            <div class="chat-body" id="chat-body"></div>

            <div class="chat-input">
               
            <label for="image" class="camera-btn">🖼️</label>

         <input type="file" id="image" name="image" accept="image/*" hidden>

            
                <input type="text" id="message" placeholder="Type a message...">
              
                <button id="send">➤</button>

                <input type="hidden" id="sender" value="<?php echo $username; ?>">
                <input type="hidden" id="receiver" value="<?php echo $selectedUser; ?>">
            </div>

            <?php else: ?>
                <div class="no-chat">Select a user to start chatting</div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
function fetchMessages() {
    $.post("fetch_msg.php", {
        sender: $('#sender').val(),
        receiver: $('#receiver').val()
    }, function(data) {
        $('#chat-body').html(data);
        $('#chat-body').scrollTop($('#chat-body')[0].scrollHeight);
    });
}

function refreshSidebar() {
    $.get("fetch_sidebar.php", function(data) {
        $('.sidebar').html('<div class="sidebar-header">Messages</div>' + data);
    });
}

function markAsRead() {
    $.post("mark_read.php", {
        sender: $('#receiver').val()
    });
}

$('#send').on('click', function () {

    let messageText = $('#message').val().trim();
    let imageInput = document.getElementById('image');
    let imageFile = imageInput.files[0];

    // Do not send empty message & empty image
    if (messageText === "" && !imageFile) {
        return;
    }

    let formData = new FormData();
    formData.append('sender', $('#sender').val());
    formData.append('receiver', $('#receiver').val());
    formData.append('message', messageText);

    if (imageFile) {
        formData.append('image', imageFile);
    }

    $.ajax({
        url: 'submit.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function () {
            $('#message').val('');
            $('#image').val('');
            fetchMessages();
        }
    });
});



// auto refresh
setInterval(fetchMessages, 2000);

if ($('#receiver').val()) {
    fetchMessages();
    markAsRead();
}

</script>


</body>
</html>