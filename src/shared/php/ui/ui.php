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
        string $addLabel = 'Search and add items',
        string $placeholder = 'Type to search...',
        string $emptyMessage = 'No items selected yet.'
    ): string {

        $normalise = fn($items) => array_map(
            fn($item) => [
                'id' => (string) $item['id'],
                'name' => (string) $item['name']
            ],
            $items
        );

        $initialItems = htmlspecialchars(
            json_encode(
                $normalise($selectedItems),
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            ),
            ENT_QUOTES,
            'UTF-8'
        );

        $options = htmlspecialchars(
            json_encode(
                $normalise($availableItems),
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
            selectedItems: <?= $initialItems ?>,
            options: <?= $options ?>,
            search: '',
            isOpen: false,

            get filteredOptions() {
                return this.options.filter(option =>
                    !this.selectedItems.some(item => item.id === option.id) &&
                    option.name.toLowerCase().includes(this.search.toLowerCase())
                );
            },

            addItem(item) {
                if (!this.selectedItems.some(i => i.id === item.id)) {
                    this.selectedItems.push({...item});
                }

                this.search = '';
                this.isOpen = false;
            },

            removeItem(id) {
                this.selectedItems = this.selectedItems.filter(
                    item => item.id !== id
                );
            },

            handleKeydown(event) {
                if (event.key === 'Escape') {
                    this.isOpen = false;
                    this.search = '';
                }

                if (event.key === 'Enter' && this.filteredOptions.length) {
                    event.preventDefault();
                    this.addItem(this.filteredOptions[0]);
                }
            }
        }"
            @click.outside="isOpen = false">

            <label class="multi-select-label">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </label>

            <!-- Selected pills -->
            <div class="multi-select-selected">

                <template x-if="selectedItems.length === 0">
                    <p class="multi-select-empty">
                        <?= htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </template>

                <template x-for="item in selectedItems" :key="item.id">
                    <span class="multi-select-pill">

                        <span x-text="item.name"></span>

                        <button
                            type="button"
                            class="multi-select-remove"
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

            <!-- Search -->
            <div class="multi-select-add">

                <label class="multi-select-add-label">
                    <?= htmlspecialchars($addLabel, ENT_QUOTES, 'UTF-8') ?>
                </label>

                <div class="multi-select-search-wrapper">

                    <input
                        type="text"
                        class="multi-select-search"
                        x-model="search"
                        @focus="isOpen = true"
                        @input="isOpen = true"
                        @keydown="handleKeydown($event)"
                        placeholder="<?= htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="off"
                        role="combobox"
                        :aria-expanded="isOpen"
                        aria-autocomplete="list">

                    <span class="multi-select-search-icon">
                        &#9906;
                    </span>

                    <!-- Dropdown -->
                    <div
                        class="multi-select-dropdown"
                        x-show="isOpen"
                        x-transition
                        x-cloak
                        role="listbox">

                        <template x-for="option in filteredOptions" :key="option.id">
                            <button
                                type="button"
                                class="multi-select-option"
                                role="option"
                                @click="addItem(option)">
                                <span x-text="option.name"></span>
                                <span class="multi-select-option-add">+</span>
                            </button>
                        </template>

                        <div
                            class="multi-select-no-results"
                            x-show="filteredOptions.length === 0">
                            No matching items found.
                        </div>

                    </div>

                </div>

            </div>

        </div>

<?php
        return ob_get_clean();
    }
}
