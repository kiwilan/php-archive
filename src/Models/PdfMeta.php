<?php

namespace Kiwilan\Archive\Models;

use DateTime;

class PdfMeta
{
    /** @var array<string> */
    protected array $keywords = [];

    public function __construct(
        protected ?string $title = null,
        protected ?string $author = null,
        protected ?string $subject = null,
        protected ?string $creator = null,
        protected ?DateTime $creationDate = null,
        protected ?DateTime $modDate = null,
        protected ?int $pages = null,
    ) {}

    public static function make(?array $details): self
    {
        if (! $details) {
            return new self;
        }

        $title = self::parseString($details['Title'] ?? null);
        $author = self::parseString($details['Author'] ?? null);
        $subject = self::parseString($details['Subject'] ?? null);
        $keywords = $details['Keywords'] ?? null;
        $creator = self::parseString($details['Creator'] ?? null);
        $creationDate = self::parseDate($details['CreationDate'] ?? null);
        $modDate = self::parseDate($details['ModDate'] ?? null, latest: true);
        $pages = $details['Pages'] ?? null;

        $self = new self(
            title: $title,
            author: $author,
            subject: $subject,
            creator: $creator,
            creationDate: $creationDate,
            modDate: $modDate,
            pages: $pages,
        );

        if (! $keywords) {
            return $self;
        }

        if (is_array($keywords)) {
            $keywords = implode(',', self::flattenStrings($keywords));
        }
        $self->keywords = explode(',', $keywords);

        $self->keywords = array_map(fn ($keyword) => trim($keyword), $self->keywords);
        $self->keywords = array_filter($self->keywords);
        $self->keywords = array_unique($self->keywords);

        return $self;
    }

    /**
     * `smalot/pdfparser` returns an array when the value is an indirect reference or a PDF array.
     */
    private static function parseString(mixed $value): ?string
    {
        if (is_array($value)) {
            return self::flattenStrings($value)[0] ?? null;
        }

        return is_string($value) ? $value : null;
    }

    /**
     * Dates are strings, except inside a PDF array where `smalot/pdfparser` returns `DateTime` objects.
     *
     * Strings without a year are ignored, because `DateTime` would complete them with the current date.
     * With multiple dates, the first valid one is used, or the last valid one if `$latest` is true.
     */
    private static function parseDate(mixed $value, bool $latest = false): ?DateTime
    {
        if ($value instanceof DateTime) {
            return $value;
        }

        if (is_array($value)) {
            foreach ($latest ? array_reverse($value) : $value as $item) {
                if ($date = self::parseDate($item, $latest)) {
                    return $date;
                }
            }

            return null;
        }

        if (! is_string($value) || ! preg_match('/\d{4}/', $value)) {
            return null;
        }

        try {
            return new DateTime($value);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * @return array<int, string>
     */
    private static function flattenStrings(array $values): array
    {
        $strings = [];
        array_walk_recursive($values, function ($value) use (&$strings) {
            if (is_string($value) && trim($value) !== '') {
                $strings[] = $value;
            }
        });

        return $strings;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    /**
     * @return array<string>
     */
    public function getKeywords(): array
    {
        return $this->keywords;
    }

    public function getCreator(): ?string
    {
        return $this->creator;
    }

    public function getCreationDate(): ?DateTime
    {
        return $this->creationDate;
    }

    public function getModDate(): ?DateTime
    {
        return $this->modDate;
    }

    public function getPages(): ?int
    {
        return $this->pages;
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'author' => $this->author,
            'subject' => $this->subject,
            'keywords' => $this->keywords,
            'creator' => $this->creator,
            'creationDate' => $this->creationDate,
            'modDate' => $this->modDate,
            'pages' => $this->pages,
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    public function __toString(): string
    {
        return $this->toJson();
    }
}
