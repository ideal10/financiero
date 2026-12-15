<?php

declare(strict_types=1);

namespace App\Home\Publications;

/**
 * Saves and deletes the entity's own publications with their images: a new
 * cover replaces the old one, removing it deletes the file, and the editor
 * images a save drops from the content (or a delete takes with it) are
 * deleted unless another publication still shows them.
 */
final readonly class EntityPublicationManager
{
    public function __construct(
        private EntityPublicationRepository $publications,
        private PublicationImages $images,
    ) {
    }

    /**
     * Creates ($id = 0) or updates a publication from the management form.
     *
     * @param  array<string, mixed>  $fields  the form (`$_POST`), see PublicationDraft::fromForm(); removeImage '1' removes the cover
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $cover  the new cover (`$_FILES['image']`), null for none
     * @param  string  $userDocument  who creates it
     * @return int the publication's id
     *
     * @throws InvalidPublication with a message per wrong field
     * @throws PublicationNotFound when updating one that doesn't exist
     */
    public function save(int $id, array $fields, ?array $cover, string $userDocument): int
    {
        $draft = PublicationDraft::fromForm($fields);
        $existing = $id === 0 ? null : ($this->publications->find($id) ?? throw new PublicationNotFound());
        $hasNewCover = $cover !== null && ($cover['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $newCover = $hasNewCover ? $this->images->storeCover($cover) : null;

        if ($existing === null) {
            return $this->publications->create($draft, $newCover, $userDocument);
        }

        $keepsCover = ! $hasNewCover && ($fields['removeImage'] ?? '') !== '1';
        $this->publications->update($id, $draft, $keepsCover ? $existing->imagePath : $newCover);

        if (! $keepsCover && $existing->imagePath !== null) {
            $this->images->delete($existing->imagePath);
        }
        $this->deleteUnused($id, array_diff($this->images->contentImages($existing->content), $this->images->contentImages($draft->content)));

        return $id;
    }

    /** @throws PublicationNotFound */
    public function delete(int $id): void
    {
        $publication = $this->publications->find($id) ?? throw new PublicationNotFound();

        $this->publications->delete($id);
        if ($publication->imagePath !== null) {
            $this->images->delete($publication->imagePath);
        }
        $this->deleteUnused($id, $this->images->contentImages($publication->content));
    }

    /**
     * @param  array<string>  $paths  editor images publication $id no longer shows
     */
    private function deleteUnused(int $id, array $paths): void
    {
        foreach ($paths as $path) {
            if ($this->publications->countUsingImage(PublicationImages::contentImageNeedle($path), $id) === 0) {
                $this->images->delete($path);
            }
        }
    }
}
