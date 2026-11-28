<div id="lister" style="font-size: large; float: right;">
    <a href="/show/listing/firmware/firmware" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="/show/report/firmware/firmware_report" title="Report">
        <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>

<h2><i class="fa fa-screwdriver"></i> <span>Firmware</span>  <button type="button" id="firmware-recheck" data-i18n="firmware.recheck" class="btn btn-default btn-xs"></button></h2>

<div id="firmware-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>
	<div id="firmware-view" class="row hide">
		<div class="col-md-3">
			<table class="table table-striped">
				<tr>
					<th data-i18n="firmware.machine_model"></th>
					<td id="firmware-machine_model"></td>
				</tr>
				<tr>
					<th data-i18n="firmware.boot_rom_version"></th>
					<td id="firmware-boot_rom_version"></td>
				</tr>
				<tr id="firmware-boot_rom_latest-view" class="hide">
					<th data-i18n="firmware.boot_rom_latest"></th>
					<td id="firmware-boot_rom_latest"></td>
				</tr>
				<tr id="firmware-boot_rom_outdated-view" class="hide">
					<th data-i18n="firmware.boot_rom_outdated"></th>
					<td id="firmware-boot_rom_outdated"></td>
				</tr>
				<tr id="firmware-hardware_model-view" class="hide">
					<th data-i18n="firmware.hardware_model"></th>
					<td id="firmware-hardware_model"></td>
				</tr>
				<tr id="firmware-ibridge_version-view" class="hide">
					<th data-i18n="firmware.ibridge_version"></th>
					<td id="firmware-ibridge_version"></td>
				</tr>
				<tr id="firmware-ibridge_latest-view" class="hide">
					<th data-i18n="firmware.ibridge_latest"></th>
					<td id="firmware-ibridge_latest"></td>
				</tr>
				<tr id="firmware-ibridge_outdated-view" class="hide">
					<th data-i18n="firmware.ibridge_outdated"></th>
					<td id="firmware-ibridge_outdated"></td>
				</tr>
			</table>
		</div>
	</div>

<script>
$(document).on('appReady', function(e, lang) {

	// Hide shell while loading; do not claim from-tab until a definitive result
	// (so a transient fail can soft-? and let prefetch recover).
	$('#firmware-cnt').empty().hide()
		.removeClass('alert-success alert-warning alert-danger alert-info')
		.removeAttr('data-mr-badge-pending data-mr-badge-from-tab');

	$('#firmware-recheck').on('click', function(e) {
		e.preventDefault();
		var $btn = $(this);
		if ($btn.prop('disabled')) {
			return;
		}
		$btn.prop('disabled', true);
		$.post(appUrl + '/module/firmware/recheck_firmware/' + serialNumber)
			.done(function() {
				window.location.reload();
			})
			.fail(function() {
				$btn.prop('disabled', false);
			});
	});

	// Get firmware data
	$.getJSON( appUrl + '/module/firmware/get_data/' + serialNumber, function( data ) {
		// Check if we have valid data
		if(! data.machine_model){
			$('#firmware-msg').text(i18n.t('no_data'));
			$('#firmware-cnt').empty().hide()
				.removeClass('alert-success alert-warning alert-danger alert-info')
				.removeAttr('data-mr-badge-pending')
				.attr('data-mr-badge-from-tab', '1');
		} else {

			// Hide
			$('#firmware-msg').text('');
			$('#firmware-view').removeClass('hide');

			// Add data
			if (data.boot_rom_outdated == "1"){
				$('#firmware-cnt').text("!")
					.removeClass('alert-success alert-warning alert-danger alert-info')
					.addClass('alert-danger')
					.css('display', '')
					.removeAttr('data-mr-badge-pending')
					.attr('data-mr-badge-from-tab', '1');
				$('#firmware-boot_rom_outdated').html(
					'<span class="label label-danger">' + $('<div>').text(i18n.t('yes')).html() + '</span>'
				);
			} else {
				$('#firmware-boot_rom_outdated').html(
					'<span class="label label-success">' + $('<div>').text(i18n.t('no')).html() + '</span>'
				);
			}
			if (data.ibridge_outdated == "1"){
				$('#firmware-cnt').text("!")
					.removeClass('alert-success alert-warning alert-danger alert-info')
					.addClass('alert-danger')
					.css('display', '')
					.removeAttr('data-mr-badge-pending')
					.attr('data-mr-badge-from-tab', '1');
				$('#firmware-ibridge_outdated').html(
					'<span class="label label-danger">' + $('<div>').text(i18n.t('yes')).html() + '</span>'
				);
			} else {
				$('#firmware-ibridge_outdated').html(
					'<span class="label label-success">' + $('<div>').text(i18n.t('no')).html() + '</span>'
				);
			}

			$('#firmware-machine_model').text(data.machine_model);
			$('#firmware-boot_rom_version').text(data.boot_rom_version);

			// Don't unhide blank rows
			if (data.boot_rom_latest !== null){
				$('#firmware-boot_rom_latest-view').removeClass('hide');
				$('#firmware-boot_rom_outdated-view').removeClass('hide');
				$('#firmware-boot_rom_latest').text(data.boot_rom_latest);
			}
			if (data.hardware_model !== null){
				$('#firmware-hardware_model-view').removeClass('hide');
				$('#firmware-hardware_model').text(data.hardware_model);
			}
			if (data.ibridge_version !== null){
				$('#firmware-ibridge_version-view').removeClass('hide');
				$('#firmware-ibridge_version').text(data.ibridge_version);
			}
			if (data.ibridge_latest !== null){
				$('#firmware-ibridge_latest-view').removeClass('hide');
				$('#firmware-ibridge_outdated-view').removeClass('hide');
				$('#firmware-ibridge_latest').text(data.ibridge_latest);
			}
		}
	}).fail(function() {
		// Fail ≠ healthy: show ? so transient errors don't wipe a good prefetch.
		$('#firmware-msg').text(i18n.t('error.loading'));
		$('#firmware-cnt')
			.text('?')
			.removeClass('alert-success alert-warning alert-danger alert-info')
			.addClass('alert-warning')
			.removeAttr('data-mr-badge-pending data-mr-badge-from-tab')
			
			.css('display', '');
	});
});

</script>