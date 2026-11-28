<?php $this->view('partials/head'); ?>

<div class="container">
    <div class="row"><span id="firmware_pull_all"></span></div>
    <div class="col-lg-5">
        <div id="GetAllFirmware-Progress" class="progress hide">
            <div class="progress-bar progress-bar-success progress-bar-striped active" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%;"></div>
            <div class="progress-bar-label"><span id="Progress-Bar-Percent"></span></div>
        </div>
        <br id="Progress-Space" class="hide">
        <div id="Firmware-Status"></div>
        <div id="Firmware-Match-Errors"></div>
    </div>
</div>  <!-- /container -->

<script>
var firmware_pull_all_running = 0;

$(document).on('appReady', function(e, lang) {

    // Get JSON of admin data
    $.getJSON(appUrl + '/module/firmware/get_admin_data', function (processdata) {

        // Build table
        var firmrows = '<table class="table table-striped table-condensed" id="firmware_status"><tbody>'

        if (processdata['last_update'] > 0){
            var date = new Date(processdata['last_update'] * 1000);
            firmrows = firmrows + '<tr><th>'+i18n.t('firmware.last_cache_update')+'</th><td id="firm_time"><span title="'+moment(date).fromNow()+'">'+moment(date).format('llll')+'</span></td></tr>';
        } else {
            firmrows = firmrows + '<tr><th>'+i18n.t('firmware.last_cache_update')+'</th><td id="firm_time">'+i18n.t('firmware.never')+'</td></tr>';
        }

        if (processdata['source'] == 1){
            firmrows = firmrows + '<tr><th>'+i18n.t('firmware.cache_source')+'</th><td id="firm_source"><a href="https://github.com/hoakleyelc/updates/" target="_blank">'+i18n.t('firmware.github')+'</a></td></tr>';
        } else if (processdata['source'] == 2){
            firmrows = firmrows + '<tr><th>'+i18n.t('firmware.cache_source')+'</th><td id="firm_source">'+i18n.t('firmware.local')+'</td></tr>';
        }

        $('#Firmware-Status').html(firmrows+'</tbody></table>') // Close table framework and assign to HTML ID
    });

    // Generate pull all button and header
    $('#firmware_pull_all').html('<h3 class="col-lg-6" >&nbsp;&nbsp;<i class="fa fa-screwdriver"></i> '+i18n.t('firmware.title_admin')+'&nbsp;&nbsp;<button id="GetAllFirmware" class="btn btn-default btn-xs">'+i18n.t("firmware.pull_in_all")+'</button>&nbsp;&nbsp;<button id="UpdateFirmware" class="btn btn-default btn-xs">'+i18n.t("firmware.update_cache_file")+'</button>&nbsp;<i id="GetAllFirmwareProgess" class="hide fa fa-cog fa-spin" aria-hidden="true"></i></h3>');

    // Update cache file function
    $('#UpdateFirmware').click(function (e) {
        // Disable buttons
        $('#GetAllFirmware').addClass('disabled');
        $('#GetAllFirmwareProgess').removeClass('hide');
        $('#UpdateFirmware').addClass('disabled');

        $.post(appUrl + '/module/firmware/update_cached_firmware_data', {}, function (processdata) {
            if(processdata['status'] == 1){
                var date = new Date(processdata['timestamp'] * 1000);
                $('#firm_time').html('<span title="'+moment(date).fromNow()+'">'+moment(date).format('llll')+'</span>')
                $('#firm_source').html('<a href="https://github.com/hoakleyelc/updates/" target="_blank">'+i18n.t('firmware.update_from_github')+'</a>')
                $('#GetAllFirmware').removeClass('disabled');
                $('#UpdateFirmware').removeClass('disabled');
                $('#GetAllFirmwareProgess').addClass('hide');

            } else if(processdata['status'] == 2){

                var date = new Date(processdata['timestamp'] * 1000);
                $('#firm_time').html('<span title="'+moment(date).fromNow()+'">'+moment(date).format('llll')+'</span>')
                $('#firm_source').html(i18n.t('firmware.update_from_local'))
                $('#GetAllFirmware').removeClass('disabled');
                $('#UpdateFirmware').removeClass('disabled');
                $('#GetAllFirmwareProgess').addClass('hide');
            }
        }, 'json');
    });

    firmware_pull_all_running = 0;

    // Process all serials
    $('#GetAllFirmware').click(function (e) {
        $('#GetAllFirmware').html(i18n.t('firmware.processing')+'...');
        $('#Progress-Bar-Percent').text('0%');
        $('#GetAllFirmware-Progress').removeClass('hide');
        $('#Progress-Space').removeClass('hide');
        $('#GetAllFirmware').addClass('disabled');
        $('#UpdateFirmware').addClass('disabled');
        $('#Firmware-Match-Errors').empty();
        firmware_pull_all_running = 1;

        $.getJSON(appUrl + '/module/firmware/pull_all_firmware_data', function (processdata) {
            if (!processdata || !processdata.length) {
                finishFirmwarePullAll();
                return;
            }
            process_firmware_chunks(processdata, 0, 0);
        }).fail(function () {
            finishFirmwarePullAll();
        });
    });
});

function finishFirmwarePullAll() {
    $('#GetAllFirmware').html(i18n.t('firmware.pull_in_all'));
    $('#GetAllFirmware').removeClass('disabled');
    $('#UpdateFirmware').removeClass('disabled');
    firmware_pull_all_running = 0;
    $("#Progress-Space").fadeOut(1200, function() {
        $('#Progress-Space').addClass('hide');
        var progresselement = document.getElementById('Progress-Space');
        if (progresselement) {
            progresselement.style.display = null;
            progresselement.style.opacity = null;
        }
    });
    $("#GetAllFirmware-Progress").fadeOut(1200, function() {
        $('#GetAllFirmware-Progress').addClass('hide');
        var progresselement = document.getElementById('GetAllFirmware-Progress');
        if (progresselement) {
            progresselement.style.display = null;
            progresselement.style.opacity = null;
        }
        $('.progress-bar').css('width', 0+'%').attr('aria-valuenow', 0);
    });
}

function appendFirmwareMatchError(status, serial) {
    var line = document.createElement('div');
    line.textContent = (status || 'Error') + ' -- ' + (serial || '');
    $('#Firmware-Match-Errors').append(line);
}

function updateFirmwarePullProgress(progressvalue, progressmax) {
    var processpercent = progressmax ? Math.round((progressvalue / progressmax) * 100) : 100;
    $('.progress-bar').css('width', (processpercent+'%')).attr('aria-valuenow', processpercent).attr('aria-valuemax', progressmax);
    $('#Progress-Bar-Percent').text(progressvalue+"/"+progressmax);
}

function process_firmware_chunks(processdata, start, progressvalue) {
    var chunkSize = 50;
    var progressmax = processdata.length;
    var chunk = processdata.slice(start, start + chunkSize);

    if (!chunk.length) {
        finishFirmwarePullAll();
        return;
    }

    $.ajax({
        url: appUrl + '/module/firmware/pull_all_firmware_data',
        type: 'POST',
        dataType: 'json',
        data: { serials: JSON.stringify(chunk) },
        timeout: 120000,
        success: function (result) {
            if (!result || !result.status || !result.results || !result.results.length) {
                var msg = (result && result.error) ? result.error : 'Chunk failed';
                for (var i = 0; i < chunk.length; i++) {
                    appendFirmwareMatchError(msg, chunk[i]);
                }
                progressvalue += chunk.length;
                updateFirmwarePullProgress(progressvalue, progressmax);
                if (progressvalue >= progressmax) {
                    finishFirmwarePullAll();
                    return;
                }
                setTimeout(function() {
                    process_firmware_chunks(processdata, start + chunkSize, progressvalue);
                }, 0);
                return;
            }
            var items = result.results;
            for (var i = 0; i < items.length; i++) {
                var status = items[i].process_status || '';
                if (status !== 'Machine processed') {
                    appendFirmwareMatchError(status, items[i].serial);
                }
            }
            progressvalue += chunk.length;
            updateFirmwarePullProgress(progressvalue, progressmax);
            if (progressvalue >= progressmax) {
                finishFirmwarePullAll();
                return;
            }
            setTimeout(function() {
                process_firmware_chunks(processdata, start + chunkSize, progressvalue);
            }, 0);
        },
        error: function(xhr, textStatus, errorThrown) {
            var msg = textStatus === 'timeout' ? 'Request timeout' : (errorThrown || textStatus);
            for (var i = 0; i < chunk.length; i++) {
                appendFirmwareMatchError(msg, chunk[i]);
            }
            progressvalue += chunk.length;
            updateFirmwarePullProgress(progressvalue, progressmax);
            if (progressvalue >= progressmax) {
                finishFirmwarePullAll();
                return;
            }
            setTimeout(function() {
                process_firmware_chunks(processdata, start + chunkSize, progressvalue);
            }, 0);
        }
    });
}

// Warning about leaving page if supported os pull all is running
window.onbeforeunload = function() {
    if (firmware_pull_all_running == 1) {
        return i18n.t('firmware.leave_page_warning');
    } else {
        return;
    }
};

</script>

<?php $this->view('partials/foot'); ?>
