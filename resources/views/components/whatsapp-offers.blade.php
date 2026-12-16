<div class="form-check">
    <input class="form-check-input" type="checkbox" name="marketing_opt_in" id="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))>
    <label class="form-check-label" for="marketing_opt_in">Also send me offers, new products and greetings on WhatsApp (optional)</label>
</div>
<div class="row g-2 mt-1">
    <div class="col-sm-6"><label class="form-label small" for="birthday">Birthday (optional)</label><input type="date" class="form-control" name="birthday" id="birthday" value="{{ old('birthday') }}"></div>
    <div class="col-sm-6"><label class="form-label small" for="anniversary">Anniversary (optional)</label><input type="date" class="form-control" name="anniversary" id="anniversary" value="{{ old('anniversary') }}"></div>
</div>
