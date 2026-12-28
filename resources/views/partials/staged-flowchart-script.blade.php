{{--
    Shared Mermaid "staged flowchart" builder.

    Items that share a stage key (e.g. the same date) form one stage; each stage links to
    every item of the next stage, stages wrap into rows of `stagesPerRow`, and rows are
    joined through an invisible turn node.

    Usage: include once inside @push('scripts'), then call
        window.StagedFlowchart.build({ items, stageKey, nodeId, title, subtitle,
                                       cssClass, classDefs, rowPrefix, turnPrefix })
    to get the Mermaid source, and render it with mermaid.run().
--}}
<script src="https://cdn.jsdelivr.net/npm/mermaid@11.17.2/dist/mermaid.min.js" integrity="sha384-EOXBFmc3gx5mb+vn0vPvvGqACToJD24hhacX5Yx+8NUUQrHIle/Qi5Bg9o3zKwW2" crossorigin="anonymous"></script>
<x-page-script name="staged-flowchart-script" />
