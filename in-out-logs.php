<?php
    include_once('header.php');
    include_once('sidebar.php');
    include('dbconn/dbconn.php');

    $last_status = null;
    $types_result = $mysqli->query("SELECT type_name , id FROM parking_type");

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $r_id       = $_POST['r_id'];
        $date_time  = $_POST['date_time'];
        $user_name  = $_POST['user_name'];
        $contact    = $_POST['contect'];
        $vehical_no = $_POST['vehical_no'];
        $vehical_type = $_POST['vehicle_type'];
        $in_out = "1";
        $sql_check = "SELECT in_out FROM in_out_log 
                        WHERE user_name = '$user_name'
                        ORDER BY id DESC LIMIT 1";
        $stmt_check = $mysqli->prepare($sql_check);
        $stmt_check->execute();
        $stmt_check->bind_result($last_in_out);
        if ($stmt_check->fetch()) {
            if ($last_in_out == 1) {
                $in_out = "0";
            }
        }
        $stmt_check->close();

        $in_outdata  = $in_out;
        echo $in_outdata;
        if (!empty($date_time) && !empty($user_name) && !empty($contact)) {

            if (empty($r_id) && empty($vehical_no)) {
                echo "Vehicle number is required when r_id is empty.";
            } else {

                $r_id = !empty($r_id) ? $r_id : "-";

                $sql = "INSERT INTO `in_out_log`(`r_id`, `in_out`, `date_time`, `user_name`, `contact`, `vehicle_no`, `Vehicle_type`) VALUES ('$r_id','$in_outdata','$date_time','$user_name','$contact','$vehical_no','$vehical_type')";
                $stmt = $mysqli->prepare($sql);

                if ($stmt->execute()) {
                    echo "Log saved successfully!";
                } else {
                    echo "Error: " . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            echo "All fields are required.";
        }
    }
?>
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h4 class="card-title">Create IN - OUT LOG</h4>
                    </div>
                    <div class="col-md-4">
                        <a href="viewlot.php" class="btn btn-primary me-2">View</a>
                    </div>
                </div>
                <form method="post" id="scanForm">
                    <div class="form-group d-flex" style="margin-bottom: 20px;">
                        <label for="r_id" class="d-block w-10" style="text-align: start; margin-top: auto; margin-bottom: auto;">Registered ID</label>
                        <input type="text" name="r_id" id="r_id" class="form-control" placeholder="Registered ID" style="width: 83.5%;">
                        <a onclick="qrread()" class="btn btn-primary me-2">QR Scan</a>
                    </div>
                    <div id="output" style="margin-bottom: 10px;"></div>
                    <div id="reader" style="width: 300px;"></div>
                    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
                    <script>
                        const qrReader = new Html5Qrcode("reader");
                        function qrread() {
                            const output = document.getElementById("output");
                            qrReader.start(
                                { facingMode: "environment" },
                                { fps: 60, qrbox: 250 },
                                (decodedText) => {
                                    console.log("QR Code scanned:", decodedText);
                                    qrReader.stop();

                                    document.getElementById("r_id").value = decodedText;

                                    fetch("get-contact.php", {
                                        method: "POST",
                                        headers: {
                                            "Content-Type": "application/x-www-form-urlencoded"
                                        },
                                        body: "qr_data=" + encodeURIComponent(decodedText)
                                    })
                                    .then(res => res.json())
                                    .then(data => {
                                        if (data.error) {
                                            output.innerHTML = "<span style='color:red;'>User not found.</span>";
                                            output.innerHTML = data.error;
                                        } else {
                                            document.getElementById("contect").value = data.contact;
                                            document.getElementById("user_name").value = data.user_name;
                                            output.innerHTML = "<strong>QR scanned successfully.</strong>";
                                        }
                                    })
                                },
                                (errorMessage) => {
                                    // console.warn("QR scan error:", errorMessage);
                                }
                            ).catch(err => {
                                console.error("Camera error:", err);
                            });
                        }
                    </script>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <select class="form-control" name="in_out" id="in_out" required>
                            <option value="1" <?= $last_status == "1" ? "selected" : "" ?>>IN</option>
                            <option value="0" <?= $last_status == "0" ? "selected" : "" ?>>OUT</option>
                        </select>   
                    </div>

                    <div class="form-group">
                        <label for="date_time">Date And Time</label>
                        <input type="hidden" class="form-control" id="date_time" name="date_time" required>
                        <input type="text" id="date_time_display" class="form-control" readonly> 
                        <script>
                            function updateDateTime() {
                                const now = new Date();
                                const offset = now.getTimezoneOffset();
                                now.setMinutes(now.getMinutes() - offset);

                                const isoString = now.toISOString();
                                const fullWithSeconds = isoString.slice(0, 19).replace("T", " ");
                                const datetimeLocal = isoString.slice(0, 16);

                                document.getElementById("date_time").value = fullWithSeconds;
                                document.getElementById("date_time_display").value = fullWithSeconds;
                            }

                            updateDateTime();
                            setInterval(updateDateTime, 1000);
                        </script>
                    </div>
                    <div class="form-group">
                        <label for="user_name">user_name</label>
                        <input type="text" name="user_name" id="user_name" class="form-control" placeholder="User Name" required>
                    </div>
                    <div class="form-group">
                        <label for="contect">Contact</label>
                        <input type="number" name="contect" id="contect" class="form-control" placeholder="Contact No." required>
                    </div>
                    <div class="form-group">
                        <label for="vehical_no">Vehicle No.</label>
                        <input type="text" name="vehical_no" id="vehical_no" class="form-control" placeholder="Vehicle No." >
                    </div>
                    <div class="form-group">
                        <label for="parkingtype"  style="text-align: start;">Parking Type</label>
                        <select class="form-control" name="vehicle_type" id="parkingtype" required>
                            <option value="">Select Parking Type</option>
                            <?php while ($type = $types_result->fetch_assoc()) { ?>
                                    <option value="<?= $type['id'] ?>"><?= $type['type_name'] ?></option>
                            <?php 
                                }
                            ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary me-2">Submit</button>
                    <button type="reset" class="btn btn-light">Cancel</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
    include_once('footer.php');
?>
