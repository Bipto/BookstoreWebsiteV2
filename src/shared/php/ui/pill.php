<?php

class ui
{
    public static function imagePicker(string $imagePath, string $id, string $name): string
    {
        ob_start();
?>

        <div x-data="{ imagePreview: '<?= htmlspecialchars($imagePath, ENT_QUOTES) ?>' }">

            <img
                id="<?= htmlspecialchars($id, ENT_QUOTES) ?>_preview"
                :src="imagePreview"
                class="view-book-image"
                loading="lazy">

            <label for="image">Change image:</label>
            <input
                type="file"
                id="<?= htmlspecialchars($id, ENT_QUOTES) ?>"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                @change="imagePreview = URL.createObjectURL($event.target.files[0])">

        </div>

    <?php
        return ob_get_clean();
    }

    public static function removablePill(string $text, string $id, string $inputName): string
    {
        ob_start();
    ?>

        <span class="genre-tag" data-genre-id="<?= $id ?>">

            <?= htmlspecialchars($text) ?>
            <button
                type="button"
                class="remove-genre"
                onclick="removeGenre(this)"
                aria-label="Remove <?= htmlspecialchars($text) ?>">
                &times;
            </button>

            <input
                type="hidden"
                name="<?= $inputName ?>"
                value="<?= htmlspecialchars($id) ?>">
        </span>

    <?php
        return ob_get_clean();
    }


    public static function multiSelect(
        array $selectedItems,
        array $availableItems,
        string $inputName,
        string $label = 'Selected items',
        string $addLabel = 'Add an item',
        string $placeholder = 'Choose an item...',
        string $emptyMessage = 'No items selected yet.'
    ): string {

        // Normalise the data so Alpine always receives id/name pairs
        $initialItems = array_map(
            fn($item) => [
                'id' => (string) $item['id'],
                'name' => (string) $item['name']
            ],
            $selectedItems
        );

        $options = array_map(
            fn($item) => [
                'id' => (string) $item['id'],
                'name' => (string) $item['name']
            ],
            $availableItems
        );

        // Safely encode data for HTML attributes
        $initialJson = htmlspecialchars(
            json_encode(
                $initialItems,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            ),
            ENT_QUOTES,
            'UTF-8'
        );

        ob_start();
    ?>

        <div
            class="multi-select"
            x-data="{
                selectedItems: <?= $initialJson ?>,
    
                options: <?= htmlspecialchars(
                                json_encode(
                                    $options,
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>,
    
                addItem(select) {
                    const id = select.value;
    
                    if (!id) return;
    
                    const item = this.options.find(item => item.id === id);
    
                    if (item && !this.selectedItems.some(i => i.id === id)) {
                        this.selectedItems.push({...item});
                    }
    
                    select.value = '';
                },
    
                removeItem(id) {
                    this.selectedItems = this.selectedItems.filter(
                        item => item.id !== id
                    );
                }
            }">

            <label class="multi-select-label">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </label>

            <div class="multi-select-selected">

                <template x-if="selectedItems.length === 0">
                    <p class="multi-select-empty">
                        <?= htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </template>

                <template x-for="item in selectedItems" :key="item.id">
                    <span class="genre-tag" :data-genre-id="item.id">

                        <span x-text="item.name"></span>

                        <button
                            type="button"
                            class="remove-genre"
                            @click="removeItem(item.id)"
                            :aria-label="'Remove ' + item.name">
                            &times;
                        </button>

                        <input
                            type="hidden"
                            name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                            :value="item.id">

                    </span>
                </template>

            </div>

            <div class="multi-select-add">

                <label>
                    <?= htmlspecialchars($addLabel, ENT_QUOTES, 'UTF-8') ?>
                </label>

                <select @change="addItem($el)">
                    <option value="">
                        <?= htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') ?>
                    </option>

                    <template x-for="option in options" :key="option.id">
                        <option
                            :value="option.id"
                            x-text="option.name"
                            :disabled="selectedItems.some(i => i.id === option.id)">
                        </option>
                    </template>

                </select>

            </div>

        </div>

<?php
        return ob_get_clean();
    }
}
