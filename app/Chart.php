<?php

namespace App;

use Graph;

/**
 * Renders JpGraph charts (mitoteam/jpgraph, loaded with
 * `MtJpGraph::load()`) for the TCPDF reports.
 */
class Chart
{
    /**
     * Renders the graph in memory as a JPEG and returns it as a TCPDF image
     * source: "@" followed by the base64 data, usable as `<img src>` in
     * writeHTML(). Nothing is written to disk, so concurrent requests, from
     * any tenant, never read each other's chart.
     */
    public static function tcpdfImageSource(Graph $graph): string
    {
        $image = $graph->Stroke(_IMG_HANDLER);

        ob_start();
        imagejpeg($image);

        return '@'.base64_encode((string) ob_get_clean());
    }
}
