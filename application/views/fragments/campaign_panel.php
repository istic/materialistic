
<div class="row">
  <div class="col-sm-6 col-md-3">
    <a href="#" class="thumbnail">
      <img src="<?php echo $campaign->photo ?>" alt="...">
    </a>
  </div>
  <div class="col-sm-6 col-md-6">
  	<h1><a href="<?php echo $campaign->URL; ?>"><?php echo $campaign->name ?></a></h1>
  	<p><?php echo $campaign->status; ?>, <?php echo number_format($campaign->backer_count); ?> backers
  	<?php if($campaign->target) { ?>
  	raised <?php echo view_currency($campaign->currency, $campaign->pledged); ?> of a total of 
  		<?php echo view_currency($campaign->currency, $campaign->target); ?> 
		<?php } ?>


<br/>

  	<?php if($campaign->target) { ?>
			(<?php number_format(printf('%d', ($campaign->pledged / $campaign->target) * 100)); ?>% Funded)
		<?php } ?>
  	</p>
  	<p><?php echo $campaign->date_start; ?> &ndash; <?php echo $campaign->date_end; ?></p>
    <?php if(isset($action)) { ?>
    	<div class="pull-right">
    		<?php echo $action ?>
    	</div>
    <?php } ?>
  </div>
</div>
