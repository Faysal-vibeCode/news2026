<div class="border-bottom pb-3 mb-3" data-repeat-row>
    <x-cms.field :name="'faq_items['.$index.'][question]'" label="Question" :value="$item['question'] ?? ''" :required="true" max="500" />
    <x-cms.field :name="'faq_items['.$index.'][answer]'" label="Answer" type="textarea" rows="3" :value="$item['answer'] ?? ''" :required="true" max="5000" />
    <button class="btn btn-outline-dark" type="button" data-repeat-remove>Remove FAQ item</button>
</div>
