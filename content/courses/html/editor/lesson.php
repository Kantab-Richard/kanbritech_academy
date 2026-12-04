<h2>Understand the topic</h2>
<p>A small practice editor lets you compare source with rendered output. This editor keeps everything in the current example and does not save files to the server. The preview is isolated in a sandboxed iframe. Use it for short fragments, then move your finished work into an actual HTML file or the manually editable course files.</p>
<h2>Worked example</h2>
<pre><code>&lt;label for=&quot;source&quot;&gt;HTML source&lt;/label&gt;&lt;br&gt;
&lt;textarea id=&quot;source&quot; rows=&quot;8&quot; style=&quot;width: 100%; box-sizing: border-box;&quot;&gt;&amp;lt;h1&amp;gt;My first page&amp;lt;/h1&amp;gt;
&amp;lt;p&amp;gt;Change this paragraph.&amp;lt;/p&amp;gt;&lt;/textarea&gt;&lt;br&gt;
&lt;button type=&quot;button&quot; id=&quot;run&quot;&gt;Run HTML&lt;/button&gt;
&lt;iframe id=&quot;preview&quot; title=&quot;Your HTML result&quot; sandbox style=&quot;width: 100%; min-height: 180px; border: 1px solid #64748b;&quot;&gt;&lt;/iframe&gt;
&lt;script&gt;
const run = () =&gt; { document.querySelector(&quot;#preview&quot;).srcdoc = document.querySelector(&quot;#source&quot;).value; };
document.querySelector(&quot;#run&quot;).addEventListener(&quot;click&quot;, run); run();
&lt;/script&gt;</code></pre>
<p>Run HTML replaces the isolated preview document. Its sandbox does not allow scripts, so this editor is for HTML and CSS experiments rather than executing arbitrary JavaScript.</p>
<h2>Practice</h2>
<p>Add a heading, an unordered list, and a details element in the editor. Run the result and test the disclosure.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;h1&gt;Study plan&lt;/h1&gt;&lt;ul&gt;&lt;li&gt;Read&lt;/li&gt;&lt;li&gt;Practice&lt;/li&gt;&lt;/ul&gt;&lt;details&gt;&lt;summary&gt;Next step&lt;/summary&gt;&lt;p&gt;Build a real page.&lt;/p&gt;&lt;/details&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Changes in this editor disappear when you reload. Put lasting lesson changes in lesson.php; the practice editor is not the admin file editor.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
