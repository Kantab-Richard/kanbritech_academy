<h2>Understand the topic</h2>
<p>SVG represents graphics as structured vector shapes. It can scale without the same pixelation as a fixed bitmap, and inline SVG participates in the DOM. A viewBox defines the coordinate system. Shapes such as rect, circle, and path describe geometry. Meaningful diagrams still need a text alternative and, when necessary, an equivalent description of their data.</p>
<h2>Worked example</h2>
<pre><code>&lt;svg viewBox=&quot;0 0 240 100&quot; width=&quot;240&quot; role=&quot;img&quot; aria-labelledby=&quot;diagram-title&quot;&gt;
&lt;title id=&quot;diagram-title&quot;&gt;Two steps: write HTML, then view the page&lt;/title&gt;
&lt;rect x=&quot;5&quot; y=&quot;20&quot; width=&quot;100&quot; height=&quot;55&quot; rx=&quot;4&quot; fill=&quot;#dcfce7&quot; stroke=&quot;#15803d&quot;/&gt;
&lt;rect x=&quot;135&quot; y=&quot;20&quot; width=&quot;100&quot; height=&quot;55&quot; rx=&quot;4&quot; fill=&quot;#e0f2fe&quot; stroke=&quot;#0369a1&quot;/&gt;
&lt;path d=&quot;M105 47 H135&quot; stroke=&quot;#334155&quot;/&gt;
&lt;text x=&quot;55&quot; y=&quot;52&quot; text-anchor=&quot;middle&quot; fill=&quot;#172033&quot;&gt;Write HTML&lt;/text&gt;
&lt;text x=&quot;185&quot; y=&quot;52&quot; text-anchor=&quot;middle&quot; fill=&quot;#172033&quot;&gt;View page&lt;/text&gt;
&lt;/svg&gt;</code></pre>
<p>The graphic uses a scalable coordinate system and a title associated through aria-labelledby. It describes a simple workflow rather than serving as unexplained decoration.</p>
<h2>Practice</h2>
<p>Write a circle centred at 50,50 with radius 20 and a green fill.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;circle cx=&quot;50&quot; cy=&quot;50&quot; r=&quot;20&quot; fill=&quot;#15803d&quot; /&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>SVG attribute names can be case-sensitive. Write viewBox with its capital B.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
